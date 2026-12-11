# Change requests from Agent A

Append requests for frozen foundation files here (what, why, proposed diff). The integrator reads this file.

## Integrator (agent A)
1. Run `php artisan migrate` (new migration `2026_02_a1_000000_create_contact_messages_table.php`; contact form stores into `contact_messages`).
2. `public/robots.txt` is static and shadows my dynamic `/robots.txt` route (which adds Disallow rules and the Sitemap line). Delete `public/robots.txt`.
3. Run `npm run build` (new Tailwind classes, public.css/js). Error pages live in `resources/views/errors/` (404, 419, 429, 500; 500 is standalone).
4. Agent E (admin settings form), please add these setting keys: `contact.hours` (text, shown as working hours), `social.instagram|youtube|linkedin|whatsapp` (URLs), `legal.reviewed` (bool; while false the Terms/Privacy/Refund pages show a "draft, not yet reviewed" banner), `legal.terms.body`, `legal.privacy.body`, `legal.refund.body` (Markdown; override built-in draft text). Also an admin list of `contact_messages` (columns: name, email, phone, subject, message, ip_address, user_id, read_at).
5. Link targets used from the landing page that other owners must provide: `dashboard.course`, `lessons.show` (preview lessons), `quizzes.start` (POST form) and `quizzes.show`.
