# Production deployment checklist

1. **Environment** (`cp .env.example .env`; the example is production-safe by default):
   `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain` (real public URL; every generated link and the
   accepted Host use it), `SESSION_SECURE_COOKIE=true`, `PAYMENT_SANDBOX_ENABLED=false`, `SSLCOMMERZ_SANDBOX=false`,
   real DB credentials, real `MAIL_*` (not `log`), gateway credentials. Never copy a local `.env` to production.
2. `composer install --no-dev --optimize-autoloader`, then `php artisan key:generate --force` (first deploy only; never rotate afterwards).
3. `php artisan migrate --force`
4. `php artisan app:make-admin you@example.com` to create the first admin.
5. **Do NOT run `db:seed` with demo content.** `DatabaseSeeder` seeds only the real site settings outside local/testing;
   `CourseSeeder`, `QuizSeeder`, `CouponSeeder` (demo `WINUP10`), `ContentSeeder` and `DemoUserSeeder` refuse to run unless
   `APP_ENV` is local/testing. Create the course, quizzes and coupons in the admin panel. Set the manual bKash/Nagad
   numbers in admin settings.
6. Caches (run with the production env loaded; the sandbox routes are only registered in local/testing, so the route
   cache must be built with `APP_ENV=production`): `php artisan config:cache && php artisan route:cache && php artisan view:cache`
   (and `php artisan event:cache`).
7. `php artisan storage:link`; make `storage/` and `bootstrap/cache/` writable by the web user only.
8. **Cache driver must support atomic locks** (`database`, `redis`, `memcached`, `file`; never `array`). Payment settlement
   and manual TrxID uniqueness rely on `Cache::lock`.
9. **Queue/scheduler:** `QUEUE_CONNECTION=sync` works but sends mail inline; for `database`/`redis` run
   `php artisan queue:work` under a supervisor. If a scheduler is added later, cron `* * * * * php artisan schedule:run`.
10. **HTTPS and Host:** terminate TLS in the web server, redirect http to https, and configure the vhost to serve only your
    domain (default vhost should reject unknown Hosts). The app also rejects other Hosts (trusted host = `APP_URL`) and
    HSTS is sent on secure production responses. Behind a reverse proxy/load balancer set `TRUSTED_PROXIES` to its IP/CIDR
    list (or `*` only if the app is reachable solely via a proxy that overwrites `X-Forwarded-*`); default is none.
11. **Logs:** `LOG_LEVEL=warning` or higher, rotate (`LOG_STACK=daily`), keep `storage/logs` out of the web root. Gateway
    secrets are redacted but treat logs as sensitive.
12. Optional: `PAYMENT_ORDER_EXPIRY_DAYS` (default 7): unpaid orders older than this must be restarted from the course page.

Known follow-up: no Content-Security-Policy is sent because the UI uses inline Alpine; adding a nonce-based CSP is future work.

## Auto-deploy (GitHub Actions)

A push to `main` runs `.github/workflows/deploy.yml`: composer install, `npm run build`, FTP upload of the files that
changed since the live version, then `public/setup.php` (clears caches, `migrate --force`, `storage:link`).

One-time setup:

1. The domain's DNS record must point at the hosting server, and `https://` must work for it.
2. The server needs PHP 8.2+, a database, and a production `.env` in `public_html/` (steps 1 and 2 above). `.env` is never uploaded.
3. cPanel → FTP Accounts: create an account whose directory is `public_html`.
4. GitHub → Settings → Secrets and variables → Actions (repository admins only):

   | Secret | Value |
   |---|---|
   | `FTP_SERVER` | The hosting server's own hostname. Not the site's domain (behind Cloudflare it has no FTP) and not an IP: the certificate is checked against this name. |
   | `FTP_USERNAME` | Full FTP account name, e.g. `deploy@your-domain` |
   | `FTP_PASSWORD` | Its password |
   | `SETUP_KEY` | Last 16 characters of `APP_KEY` in the server's `.env` |

5. The first run uploads everything, `vendor/` included, and is slow. Later runs send only changed files. To force a full
   upload: Actions → Deploy to Live (cPanel) → Run workflow → `full_upload`.

Each deploy clears the caches from step 6; re-run that step afterwards if you want them cached.
Files deleted from the repo stay on the server until they are listed in `deploy/retired-files.txt`.
