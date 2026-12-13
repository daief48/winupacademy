<?php

namespace App\Services\Admin;

/**
 * The editable site settings, grouped for the admin forms. Only keys listed here can be written from the admin forms.
 * Field ids replace "." with "__" (dots in input names are awkward in PHP/Laravel).
 *
 * Each group has a "context": 'settings' (the Site settings page) or 'landing' (the Landing content studio).
 * Landing groups also carry a 'section' anchor (the id of the matching public section, for the live preview to scroll to)
 * and an 'icon'. Fields marked 'live' => true get instant, type-as-you-go preview sync.
 */
class SettingsSchema
{
    public static function id(string $key): string
    {
        return str_replace('.', '__', $key);
    }

    /** @return array<string, array{title: string, context: string, hint?: string, section?: ?string, icon?: string, fields: list<array<string, mixed>>}> */
    public static function groups(): array
    {
        $text = fn (string $key, string $label, array $extra = []) => ['key' => $key, 'label' => $label, 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']] + $extra;
        $area = fn (string $key, string $label, int $max = 5000, array $extra = []) => ['key' => $key, 'label' => $label, 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:'.$max]] + $extra;
        $url = fn (string $key, string $label) => ['key' => $key, 'label' => $label, 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255', 'url:https,http']];
        $int = fn (string $key, string $label, int $min, int $max, string $hint) => ['key' => $key, 'label' => $label, 'type' => 'number', 'rules' => ['required', 'integer', "min:$min", "max:$max"], 'hint' => $hint];
        $pay = fn (string $key, string $label) => ['key' => $key, 'label' => $label, 'type' => 'text', 'rules' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()X]{6,20}$/i'], 'hint' => 'The number students send money to. Leave empty to hide this method at checkout.'];

        return [
            // ---------------------------------------------------------------
            // Site settings page (context: settings)
            // ---------------------------------------------------------------
            'brand' => ['title' => 'Site and contact', 'context' => 'settings', 'fields' => [
                ['key' => 'brand.logo', 'label' => 'Site logo', 'type' => 'image', 'dir' => 'brand', 'hint' => 'Shown in the header, footer and on the sign-in screens. A wide PNG or WebP on a transparent background works best. Up to 2 MB; SVG is not accepted.'],
                ['key' => 'brand.favicon', 'label' => 'Favicon (browser-tab icon)', 'type' => 'image', 'dir' => 'brand', 'hint' => 'The small icon shown on the browser tab. A square PNG (for example 32×32 or 512×512) works best. Empty = the site logo.'],
                $text('site.name', 'Site name'),
                $text('site.tagline', 'Tagline'),
                $text('site.description', 'Footer description', ['hint' => 'The short line under the tagline in the footer.']),
                $text('contact.address', 'Address'),
                $text('contact.phone', 'Contact phone', ['rules' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s()]+$/'], 'hint' => 'Public contact number. Never used as a payment number.']),
                $text('contact.email', 'Contact email', ['rules' => ['nullable', 'email:rfc', 'max:190']]),
                $url('social.facebook', 'Facebook page URL'),
                $url('social.youtube', 'YouTube URL'),
                $url('social.instagram', 'Instagram URL'),
                $url('social.linkedin', 'LinkedIn URL'),
                $text('social.whatsapp', 'WhatsApp link or number'),
                $text('contact.hours', 'Working hours'),
            ]],
            'quiz' => ['title' => 'Free quiz limits', 'context' => 'settings', 'hint' => 'Premium students are never limited by these; a quiz\'s own "max attempts" still applies.', 'fields' => [
                $int('quiz.guest_attempts_per_quiz', 'Guest attempts per quiz', 0, 50, 'How many times a visitor without an account may take the same quiz.'),
                $int('quiz.guest_quiz_limit', 'Guest quizzes', 0, 50, 'How many different free quizzes a visitor may touch.'),
                $int('quiz.free_user_attempts_per_quiz', 'Free student attempts per quiz', 0, 100, 'Attempts per quiz for signed-in students without premium.'),
            ]],
            'payment' => ['title' => 'Manual payment (bKash / Nagad)', 'context' => 'settings', 'fields' => [
                $pay('payment.manual.bkash_number', 'bKash receiving number'),
                $pay('payment.manual.nagad_number', 'Nagad receiving number'),
                $area('payment.manual.instructions', 'Payment instructions', 2000, ['hint' => 'Shown to the student before they submit a TrxID.']),
            ]],
            'policies' => ['title' => 'Policy pages (drafts)', 'context' => 'settings', 'hint' => 'Plain text; blank lines separate paragraphs. Have these reviewed before publishing.', 'fields' => [
                ['key' => 'legal.reviewed', 'label' => 'Policies have been reviewed', 'type' => 'bool', 'hint' => 'Hides the "draft, not yet reviewed" banner on the Terms, Privacy and Refund pages.'],
                $area('policy.privacy', 'Privacy policy', 30000),
                $area('policy.terms', 'Terms of service', 30000),
                $area('policy.refund', 'Refund policy', 30000),
            ]],

            // ---------------------------------------------------------------
            // Landing content studio (context: landing) — one panel per section
            // ---------------------------------------------------------------
            'hero' => ['title' => 'Hero', 'context' => 'landing', 'section' => 'home-hero', 'icon' => 'sparkles', 'hint' => 'The first thing visitors see. Leave any field empty to use its default.', 'fields' => [
                $text('hero.title', 'Hero title', ['live' => true, 'hint' => 'Empty = the course title.']),
                $area('hero.subtitle', 'Hero subtitle', 500, ['live' => true, 'hint' => 'Empty = the course subtitle.']),
                $text('hero.cta_text', 'Primary button text', ['rules' => ['nullable', 'string', 'max:60'], 'hint' => 'The enrol button. Empty = "Enroll Now".']),
                $text('hero.cta_secondary', 'Secondary button text', ['rules' => ['nullable', 'string', 'max:60'], 'live' => true, 'hint' => 'Empty = "Try Free Quiz".']),
                $text('hero.curriculum_text', 'Curriculum link text', ['rules' => ['nullable', 'string', 'max:60'], 'live' => true, 'hint' => 'Empty = "View Course Curriculum".']),
                $text('hero.badge_text', 'Instructor photo badge', ['rules' => ['nullable', 'string', 'max:40'], 'live' => true, 'hint' => 'Empty = "Lead Instructor".']),
                $text('hero.learners_label', 'Learners chip label', ['rules' => ['nullable', 'string', 'max:40'], 'hint' => 'Empty = "Learners".']),
            ]],
            'about' => ['title' => 'About the course', 'context' => 'landing', 'section' => 'about-course', 'icon' => 'book', 'hint' => 'The "About the course" block. Leave a field empty to fall back to the course record.', 'fields' => [
                ['key' => 'about.show', 'label' => 'Show this section', 'type' => 'bool', 'default' => true, 'hint' => 'Turn the whole "About the course" section on or off.'],
                $text('about.eyebrow', 'Eyebrow (English)', ['live' => true, 'hint' => 'Small label above the title. Empty = "About the course".']),
                $text('about.title', 'Title', ['live' => true, 'hint' => 'Empty = the course title.']),
                $text('about.subtitle', 'Subtitle', ['live' => true, 'hint' => 'Empty = the course subtitle.']),
                $area('about.body', 'Description', 5000, ['hint' => 'Markdown supported. Empty = the course description.']),
                ['key' => 'about.stats', 'label' => 'Stat cards', 'type' => 'stats', 'hint' => 'One per line: Label | Value. Use {modules}, {lessons}, {quizzes}, {students}, {minutes} for live numbers (e.g. "Modules | {modules}"). Leave empty to auto-build Modules / Lessons / Quizzes.'],
            ]],
            'instructor' => ['title' => 'Instructor', 'context' => 'landing', 'section' => 'instructor', 'icon' => 'user', 'hint' => 'Clear the name to hide the instructor section.', 'fields' => [
                $text('instructor.name', 'Instructor name', ['live' => true]),
                $text('instructor.title', 'Instructor title', ['live' => true]),
                $area('instructor.bio', 'Instructor bio', 2000),
                ['key' => 'instructor.photo', 'label' => 'Instructor photo', 'type' => 'image', 'dir' => 'instructor', 'hint' => 'JPG, PNG or WebP, up to 2 MB. SVG is not accepted.'],
            ]],
            'metrics' => ['title' => 'Stats & partners', 'context' => 'landing', 'section' => 'partners', 'icon' => 'chart', 'hint' => 'The proof strip under the hero. Leave a stat empty to hide it.', 'fields' => [
                $text('stats.students', 'Stat: students', ['rules' => ['nullable', 'string', 'max:20']]),
                $text('stats.graduates', 'Stat: graduates', ['rules' => ['nullable', 'string', 'max:20']]),
                $text('stats.years', 'Stat: years', ['rules' => ['nullable', 'string', 'max:20']]),
                ['key' => 'partners', 'label' => 'Partners', 'type' => 'partners', 'hint' => 'One per line: Name | logo path (for example "NSDA | images/partners/nsda.png"). Paths must start with images/ or storage/.'],
            ]],
            'offer' => ['title' => 'Offer banner', 'context' => 'landing', 'section' => 'home-hero', 'icon' => 'tag', 'hint' => 'A small promo badge. The real price is still set on the course.', 'fields' => [
                ['key' => 'offer.enabled', 'label' => 'Show the offer banner', 'type' => 'bool', 'hint' => 'Display text only. The real price is set on the course.'],
                $text('offer.text', 'Offer text', ['live' => true]),
            ]],
            'outcomes' => ['title' => 'Outcomes', 'context' => 'landing', 'section' => 'outcomes', 'icon' => 'academic', 'hint' => 'The "What you will learn" section heading. The outcome tiles come from the course.', 'fields' => [
                $text('outcomes.eyebrow', 'Eyebrow', ['hint' => 'Empty = "What you will learn".']),
                $text('outcomes.title', 'Title', ['hint' => 'Empty = "Skills you will build in this course".']),
                $text('outcomes.highlight', 'Highlighted word', ['hint' => 'A word from the title shown as a gradient. Empty = "Skills".']),
            ]],
            'benefits' => ['title' => 'Benefits', 'context' => 'landing', 'section' => 'benefits', 'icon' => 'star', 'hint' => 'The "Why learn with us" section heading. The benefit tiles come from the course.', 'fields' => [
                $text('benefits.eyebrow', 'Eyebrow', ['hint' => 'Empty = "Benefits".']),
                $text('benefits.title', 'Title', ['hint' => 'Empty = "Why learn with us".']),
                $text('benefits.highlight', 'Highlighted word', ['hint' => 'A word from the title shown as a gradient. Empty = "learn".']),
            ]],
            'compare' => ['title' => 'Free vs Premium', 'context' => 'landing', 'section' => 'compare', 'icon' => 'clipboard', 'hint' => 'The free-versus-premium comparison section.', 'fields' => [
                $text('compare.eyebrow', 'Eyebrow', ['hint' => 'Empty = "Free vs Premium".']),
                $text('compare.title', 'Title', ['hint' => 'Empty = "What you get with each".']),
                $text('compare.highlight', 'Highlighted word', ['hint' => 'A word from the title shown as a gradient. Empty = "each".']),
                $text('compare.cta_text', 'Button text', ['rules' => ['nullable', 'string', 'max:60'], 'hint' => 'The unlock button. Empty = "Unlock Premium".']),
                $area('compare.rows', 'Comparison rows', 3000, ['hint' => 'One row per line: Feature | Free | Premium. In the Free and Premium columns use "yes" for a green tick, "premium" (or "lock") for a lock, or any other text to show it as written. Leave empty to use the default comparison.']),
            ]],
            'contact' => ['title' => 'Contact', 'context' => 'landing', 'section' => 'contact', 'icon' => 'chat', 'hint' => 'The contact section heading and button. Address, phone and email come from Site settings.', 'fields' => [
                $text('contact.eyebrow', 'Eyebrow', ['hint' => 'Empty = "Contact".']),
                $text('contact.title', 'Title', ['hint' => 'Empty = "Questions? Talk to us".']),
                $text('contact.highlight', 'Highlighted word', ['hint' => 'A word from the title shown as a gradient. Empty = "Talk to us".']),
                $text('contact.subtitle', 'Subtitle', ['hint' => 'Empty = "Ask about the course, payment or access and we will help.".']),
                $text('contact.cta_text', 'Button text', ['rules' => ['nullable', 'string', 'max:60'], 'hint' => 'The message button. Empty = "Send us a message".']),
            ]],

            // ---------------------------------------------------------------
            // SEO page (context: seo) — site-wide meta, read by layouts/partials/head
            // and public/partials/seo. Every field is optional: empty falls back to a
            // default built from the site name, tagline and logo.
            // ---------------------------------------------------------------
            'seo_meta' => ['title' => 'Search engines', 'context' => 'seo', 'hint' => 'How Winup Academy appears in Google. Pages that set their own title and description (courses, quizzes) keep them; these are the site-wide defaults.', 'fields' => [
                $text('seo.title', 'Default meta title', ['rules' => ['nullable', 'string', 'max:150'], 'hint' => '50–60 characters. The title for pages that do not set their own. Empty = site name + tagline.']),
                $area('seo.description', 'Default meta description', 400, ['hint' => '150–160 characters. The grey summary under the title in Google. Empty = your tagline.']),
                $area('seo.keywords', 'Meta keywords', 500, ['hint' => 'Comma-separated, e.g. CBT&A, TVET, assessor training, Winup Academy. Minor ranking value — leave empty if unsure.']),
                ['key' => 'seo.canonical', 'label' => 'Home canonical URL', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255', 'url:https,http'], 'hint' => 'Pins one address for the homepage (with or without www). Empty = the current URL.'],
                $text('seo.gsc_verification', 'Google Search Console code', ['rules' => ['nullable', 'string', 'max:200'], 'hint' => 'Search Console → Settings → Ownership verification → HTML tag: paste only the content="..." value, not the whole tag.']),
            ]],
            'seo_social' => ['title' => 'Social sharing (Open Graph)', 'context' => 'seo', 'hint' => 'What shows when a link is shared on Facebook, WhatsApp or LinkedIn. Empty fields fall back to the meta title and description above.', 'fields' => [
                $text('seo.og_title', 'Share title', ['rules' => ['nullable', 'string', 'max:150'], 'hint' => 'Empty = the meta title.']),
                $area('seo.og_description', 'Share description', 300, ['hint' => 'Empty = the meta description.']),
                ['key' => 'seo.og_image', 'label' => 'Share image', 'type' => 'image', 'dir' => 'seo', 'hint' => '1200×630 recommended. JPG, PNG or WebP up to 2 MB. Empty = the site logo.'],
            ]],
            // robots.txt — its own admin page (context: robots), served at /robots.txt.
            'seo_robots' => ['title' => 'robots.txt', 'context' => 'robots', 'hint' => 'Served at /robots.txt. Leave empty for the safe default that allows the public site and blocks admin, dashboard, checkout and account pages. A "Sitemap:" line is added automatically if you leave it out.', 'fields' => [
                $area('seo.robots', 'robots.txt contents', 3000, ['hint' => 'One directive per line, e.g. "Disallow: /private".']),
            ]],

            // ---------------------------------------------------------------
            // Tracking & pixels (context: tracking) — injected into the public
            // site by public/partials/tracking only when a provider is enabled
            // AND its id is set. IDs are format-checked so a bad paste can never
            // produce a broken script tag.
            // ---------------------------------------------------------------
            'tracking' => ['title' => 'Tracking & pixels', 'context' => 'tracking', 'hint' => 'Marketing and analytics tags for the public site. Each one loads only when it is enabled and its id is filled in.', 'fields' => [
                ['key' => 'tracking.gtm_enabled', 'label' => 'Enable Google Tag Manager', 'type' => 'bool', 'hint' => 'Recommended if you manage several tags — GTM then controls the rest from its own dashboard.'],
                ['key' => 'tracking.gtm_id', 'label' => 'GTM container ID', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:20', 'regex:/^GTM-[A-Z0-9]+$/'], 'hint' => 'Looks like GTM-XXXXXXX.'],
                ['key' => 'tracking.ga4_enabled', 'label' => 'Enable Google Analytics 4', 'type' => 'bool', 'hint' => 'Skip this if GA4 is already set up inside your Tag Manager container, or it will be counted twice.'],
                ['key' => 'tracking.ga4_id', 'label' => 'GA4 measurement ID', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:20', 'regex:/^G-[A-Z0-9]+$/'], 'hint' => 'Looks like G-XXXXXXXXXX.'],
                ['key' => 'tracking.fb_pixel_enabled', 'label' => 'Enable Meta (Facebook) Pixel', 'type' => 'bool'],
                ['key' => 'tracking.fb_pixel_id', 'label' => 'Meta Pixel ID', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:32', 'regex:/^\d+$/'], 'hint' => 'The 15–16 digit number from Events Manager.'],
                ['key' => 'tracking.tiktok_enabled', 'label' => 'Enable TikTok Pixel', 'type' => 'bool'],
                ['key' => 'tracking.tiktok_id', 'label' => 'TikTok Pixel ID', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:40', 'regex:/^[A-Z0-9]+$/i'], 'hint' => 'The pixel code from TikTok Events Manager.'],
            ]],
        ];
    }

    /** @return array<string, array{title: string, context: string, hint?: string, section?: ?string, icon?: string, fields: list<array<string, mixed>>}> */
    public static function groupsFor(string $context): array
    {
        return array_filter(self::groups(), fn ($g) => ($g['context'] ?? 'settings') === $context);
    }

    /** @return array<string, array<string, mixed>> keyed by setting key */
    public static function fields(): array
    {
        $all = [];
        foreach (self::groups() as $group) {
            foreach ($group['fields'] as $field) {
                $all[$field['key']] = $field;
            }
        }

        return $all;
    }

    /** @return array<string, array<string, mixed>> keyed by setting key, for one context */
    public static function fieldsFor(string $context): array
    {
        $all = [];
        foreach (self::groupsFor($context) as $group) {
            foreach ($group['fields'] as $field) {
                $all[$field['key']] = $field;
            }
        }

        return $all;
    }

    /** @return list<array{name: string, logo: string}> */
    public static function parsePartners(?string $text): array
    {
        $out = [];
        foreach (preg_split('/\R/u', (string) $text) ?: [] as $line) {
            if (trim($line) === '') {
                continue;
            }
            [$name, $logo] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');
            $out[] = ['name' => $name, 'logo' => $logo];
        }

        return array_slice($out, 0, 20);
    }

    public static function partnersToText(mixed $partners): string
    {
        return collect(is_array($partners) ? $partners : [])->map(fn ($p) => ($p['name'] ?? '').' | '.($p['logo'] ?? ''))->implode("\n");
    }

    /** @return list<array{label: string, value: string}> */
    public static function parseStats(?string $text): array
    {
        $out = [];
        foreach (preg_split('/\R/u', (string) $text) ?: [] as $line) {
            if (trim($line) === '') {
                continue;
            }
            [$label, $value] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');
            if ($label === '') {
                continue;
            }
            $out[] = ['label' => mb_substr($label, 0, 40), 'value' => mb_substr($value, 0, 40)];
        }

        return array_slice($out, 0, 6);
    }

    public static function statsToText(mixed $stats): string
    {
        return collect(is_array($stats) ? $stats : [])->map(fn ($s) => ($s['label'] ?? '').' | '.($s['value'] ?? ''))->implode("\n");
    }

    /**
     * Parse the "Feature | Free | Premium" lines of the compare.rows setting into table rows.
     * Each row is list-indexed [feature, free, premium] to match the comparison blade's foreach.
     *
     * @return list<array{0: string, 1: string, 2: string}>
     */
    public static function parseCompareRows(?string $text): array
    {
        $out = [];
        foreach (preg_split('/\R/u', (string) $text) ?: [] as $line) {
            if (trim($line) === '') {
                continue;
            }
            [$feature, $free, $premium] = array_pad(array_map('trim', explode('|', $line, 3)), 3, '');
            if ($feature === '') {
                continue;
            }
            $out[] = [mb_substr($feature, 0, 120), mb_substr($free, 0, 120), mb_substr($premium, 0, 120)];
        }

        return array_slice($out, 0, 20);
    }
}
