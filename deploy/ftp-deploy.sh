#!/usr/bin/env bash
# Upload a release to a cPanel FTP account: only what changed since the live version.
#
#   bash deploy/ftp-deploy.sh <ftp-url>
#   env: FTP_USER, FTP_PASS (required); FULL_UPLOAD=true forces the full mirror;
#        DEPLOY_TMP scratch dir (default /tmp)
#   needs: full git history (checkout fetch-depth: 0), public/version.txt stamped,
#          composer install done (vendor/, bootstrap/cache/*.php) and npm run build
#          done (public/build/)
#
# The server's public/version.txt is the deploy state (read over FTP — straight from
# the origin, with no HTTP cache or CDN in between):
#   "<sha>"                          that commit is completely live
#   "deploying <base> <head>..."     a deploy from <base> started and never finished; each
#                                    listed head may have left some of its files behind
#   "deploying full <head>", other   unknown state -> full mirror
# The marker goes up before any file and the plain SHA only after everything else, so after
# a run that died half-way the next run re-sends git diff <base>..<head> for every unfinished
# head as well as its own — a revert or a different branch cannot leave a half-deployed file.
#
# Always uploaded, because git diff can never list them:
#   public/build/     gitignored Vite output; with Tailwind the CSS depends on the classes
#                     used in Blade files, so practically every release changes it
#   public/setup.php  the migration entry point the workflow curls after each upload
# vendor/ goes up only when composer.lock changed; vendor/autoload.php + vendor/composer/
# (the optimized classmap also lists app/ classes) and bootstrap/cache/*.php always go.
# Never deletes: files a release retired are removed by name (deploy/retired-files.txt).
set -euo pipefail

URL=${1:?usage: ftp-deploy.sh <ftp-url>}
T=${DEPLOY_TMP:-/tmp}
STAGE=$T/deploy-stage
: "${FTP_USER:?FTP_USER missing}" "${FTP_PASS:?FTP_PASS missing}"
[ -f public/version.txt ] || { echo "::error::public/version.txt not stamped"; exit 1; }
[ -d public/build ] || { echo "::error::public/build missing — run npm run build first"; exit 1; }
HEAD_SHA=$(tr -d '[:space:]' < public/version.txt)

# TLS is mandatory and the certificate is checked, so the password never travels in the clear
# or to another machine. That needs FTP_SERVER to be the hosting server's own hostname (the
# name on its certificate) — not the site's domain, which may sit behind a CDN, and not an IP.
SETTINGS='set ftp:ssl-allow yes
set ftp:ssl-force yes
set ftp:ssl-protect-data yes
set ssl:verify-certificate yes
set net:max-retries 3
set net:timeout 30'
ftp() { lftp -u "$FTP_USER","$FTP_PASS" "$URL"; }   # lftp commands on stdin

# Paths (on stdin) the full mirror would upload: the same excludes as its --exclude list,
# plus --exclude-glob .git* (any path component starting with .git).
deployable() {
  grep -Ev '^(\.git/|\.github/|\.env|node_modules/|tests/|docs/|deploy/|public/robots\.txt$|public/version\.txt$)' \
    | awk -F/ '{ for (i = 1; i <= NF; i++) if ($i ~ /^\.git/) next; print }' || true
}
valid() { [[ $1 =~ ^[0-9a-f]{7,40}$ ]] && git cat-file -e "$1^{commit}" 2>/dev/null; }

# Where is the docroot? The main cPanel login starts in the home folder (docroot /public_html);
# an FTP account whose directory is public_html starts inside it (docroot /). Guessing wrong
# would put the site in public_html/public_html, so look — and stop if the login fails.
LISTING=$(printf '%s\nset cmd:fail-exit yes\ncls -1 /\nbye\n' "$SETTINGS" | ftp) \
  || { echo "::error::FTP login or listing failed — check FTP_SERVER, FTP_USERNAME and FTP_PASSWORD"; exit 1; }
ROOT=''
if printf '%s\n' "$LISTING" | grep -qE '^/?public_html[/@]?$'; then ROOT=/public_html; fi
echo "== docroot over FTP: ${ROOT:-/}"

# 1. What is live?
STATE=''
for try in 1 2; do
  if STATE=$( { printf '%s\ncat "%s/public/version.txt"\nbye\n' "$SETTINGS" "$ROOT" | ftp; } 2>/dev/null ); then
    break
  fi
  STATE=''; sleep 5
done
read -r -a W <<< "$STATE" || true
BASE='' PENDING=''
if [ "${FULL_UPLOAD:-false}" = true ]; then
  echo "FULL_UPLOAD=true -> full mirror"
elif [ "${#W[@]}" -eq 1 ] && valid "${W[0]}"; then
  BASE=${W[0]}
elif [ "${#W[@]}" -ge 3 ] && [ "${W[0]}" = deploying ] && valid "${W[1]}"; then
  BASE=${W[1]}; PENDING="${W[*]:2}"
  for h in $PENDING; do valid "$h" || { BASE=''; break; }; done
  if [ -n "$BASE" ]; then echo "unfinished deploy(s) $PENDING from $BASE -> their files go up again"; fi
fi
# An older run queued behind a newer one must not mirror its older tree over the live site.
if [ -n "$BASE" ] && [ -z "$PENDING" ] && [ "$(git rev-parse "$BASE")" != "$(git rev-parse HEAD)" ] \
   && git merge-base --is-ancestor HEAD "$BASE"; then
  echo "::warning::live $BASE already contains $HEAD_SHA — nothing uploaded (a rollback needs full_upload)"
  exit 0
fi
MODE=full
if [ -n "$BASE" ] && git merge-base --is-ancestor "$BASE" HEAD; then
  MODE=diff
  : > "$T/deploy-all.txt"
  for h in $PENDING HEAD; do
    # D too: a file an unfinished run deleted is re-sent if HEAD has it (the -f test below)
    git -c core.quotepath=off diff --name-only --no-renames --diff-filter=ACDMRT "$BASE" "$h" >> "$T/deploy-all.txt"
  done
  # Names git can only print C-quoted (quotes, backslashes, control chars) — let the mirror handle them.
  if grep -q '^"' "$T/deploy-all.txt"; then
    echo "::warning::a changed path needs C-quoting -> full mirror (slow)"
    MODE=full
  fi
elif [ "${FULL_UPLOAD:-false}" != true ]; then
  echo "::warning::live state '${STATE//$'\n'/ }' gives no usable base for $HEAD_SHA -> full mirror (slow)"
fi

# 2. What goes up
VENDOR=1
MARK="deploying full $HEAD_SHA"
rm -rf "$STAGE"; mkdir -p "$STAGE"
: > "$T/deploy-changed.txt"
if [ "$MODE" = diff ]; then
  VENDOR=0
  MARK="deploying $BASE${PENDING:+ $PENDING} $HEAD_SHA"
  for h in $PENDING HEAD; do
    git diff --quiet "$BASE" "$h" -- composer.lock || VENDOR=1
  done
  sort -u "$T/deploy-all.txt" | deployable > "$T/deploy-changed.txt"
  stage() { mkdir -p "$STAGE/$(dirname "$1")" && cp -a "$1" "$STAGE/$1"; }
  while IFS= read -r f; do
    if [ -f "$f" ]; then stage "$f"; fi
  done < "$T/deploy-changed.txt"
  # A new folder that only holds a placeholder (.gitignore/.gitkeep) must still exist.
  { grep -E '(^|/)\.git[^/]*$' "$T/deploy-all.txt" || true; } | sort -u | while IFS= read -r f; do
    d=$(dirname "$f")
    if [ -e "$f" ] && [ "$d" != . ] && printf '%s/x\n' "$d" | deployable | grep -q .; then mkdir -p "$STAGE/$d"; fi
  done
  # Gitignored build output and the migration entry point are never in a git diff.
  mkdir -p "$STAGE/public"
  cp -a public/build "$STAGE/public/"
  if [ -f public/setup.php ]; then stage public/setup.php; fi
  for f in vendor/autoload.php vendor/composer/* bootstrap/cache/*.php; do
    if [ -f "$f" ]; then stage "$f"; fi
  done
  if [ "$VENDOR" = 1 ]; then cp -a vendor "$STAGE/"; fi
  # Newer than anything already on the server. vendor packages keep composer's archive
  # times, so lftp still skips the unchanged ones.
  find "$STAGE" -path "$STAGE/vendor" -prune -o -type f -exec touch {} +
  echo "== live $BASE -> $HEAD_SHA: $(wc -l < "$T/deploy-changed.txt") changed file(s), vendor changed: $VENDOR"
  sed 's/^/   /' "$T/deploy-changed.txt"
fi

# 3. lftp script: marker, upload, plain SHA last, then retired files
printf '%s\n' "$MARK" > "$T/deploy-mark.txt"
sed -e '/^[[:space:]]*#/d' -e '/^[[:space:]]*$/d' \
    -e "s#^\(tests\|docs\|\.git\|\.github\)/\$#rm -r -f $ROOT/\1#;t" -e "s#^#rm -f $ROOT/#" \
    deploy/retired-files.txt > "$T/retired.lftp"
{
  echo "$SETTINGS"
  # A fresh docroot has no public/ yet (put never creates folders). This runs before
  # fail-exit, so "already exists" is harmless.
  echo "mkdir -p -f \"$ROOT/public\""
  # A failed transfer must fail the job, else the rm lines at the end set the exit code.
  echo "set cmd:fail-exit yes"
  echo "put \"$T/deploy-mark.txt\" -o \"$ROOT/public/version.txt\""
  # --upload-older: a reverted/downgraded file (older, maybe the same size) must still
  # replace the newer one; unchanged vendor files keep identical archive times and are
  # still skipped.
  if [ "$MODE" = diff ]; then
    echo "mirror -R --verbose --overwrite --upload-older \"$STAGE\" \"${ROOT:-/}\""
  else
    printf '%s \\\n' "mirror -R --verbose --overwrite --upload-older" \
      "--exclude-glob .git*" "--exclude '^\.git/'" "--exclude '^\.github/'" "--exclude '^\.env'" \
      "--exclude '^node_modules/'" "--exclude '^tests/'" "--exclude '^docs/'" \
      "--exclude '^deploy/'" "--exclude '^public/robots\.txt$'" "--exclude '^public/version\.txt$'"
    echo ". ${ROOT:-/}"
  fi
  echo "put \"public/version.txt\" -o \"$ROOT/public/version.txt\""
  echo "source \"$T/retired.lftp\""
  echo "bye"
} > "$T/deploy-upload.lftp"

echo "== mode: $MODE"
ftp < "$T/deploy-upload.lftp"
echo "== upload done ($MODE), $HEAD_SHA live"
