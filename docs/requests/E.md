# Requests from Agent E (admin panel)

## Integrator
* **New migration** `database/migrations/2026_02_e1_000000_create_admin_activity_logs_table.php` (additive: `admin_activity_logs`). Run `php artisan migrate` on MySQL. Until then the admin panel works; the activity log just records nothing and its page shows a notice.
* **`php artisan storage:link`** is required: uploads (course thumbnail, testimonial photo, instructor photo) go to the `public` disk under `uploads/...`. The DB stores paths relative to `public/` such as `storage/uploads/courses/<random>.jpg`, so public views can use `asset($course->thumbnail)`, like the seeded `instructor.photo` (`images/...`).
* Run `npm run build` once: admin views add Tailwind classes. (Charts use inline `style="width:..%"`, so they work even before the build.)

## Frozen layout (`resources/views/layouts/admin.blade.php`)
Please add sidebar links (all routes exist): `admin.pricing.index` (Pricing, icon `tag`) and `admin.activity.index` (Activity log, icon `clock`). The pending-payments counter could link to `admin.payments.index` with `?view=queue`. Both pages are reachable today from the Courses page, Coupons page and the dashboard.

## Agent A (public site): new setting keys written by the admin Settings form
Existing keys keep their meaning. New keys (all strings, empty by default; fall back gracefully when empty):
* `social.youtube`, `social.instagram`, `social.linkedin`: https URLs, shown in the footer when non-empty.
* `policy.privacy`, `policy.terms`, `policy.refund`: policy page drafts as plain text, blank line = new paragraph. Render escaped (`nl2br(e())` or split on blank lines), never `{!! !!}`. If empty, keep the current static copy.
* `partners` is written as `[{name, logo}]` where logo is a path relative to `public/` starting with `images/` or `storage/`.
* `instructor.photo` may now be `storage/uploads/instructor/<random>.<ext>` (relative to `public/`).
* `offer.enabled` is written as a real boolean; the three `quiz.*` limits are written as integers.

## Agent B / C / D
Nothing required. Admin approve/reject/refund use `EnrollmentService` only. Course thumbnail/testimonial avatar paths are relative to `public/` (see above).
