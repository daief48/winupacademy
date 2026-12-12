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
                $text('site.name', 'Site name'),
                $text('site.tagline', 'Tagline'),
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
            'hero' => ['title' => 'Hero', 'context' => 'landing', 'section' => 'home-hero', 'icon' => 'sparkles', 'hint' => 'The first thing visitors see. Leave the title empty to fall back to the course title.', 'fields' => [
                $text('hero.title', 'Hero title', ['live' => true]),
                $area('hero.subtitle', 'Hero subtitle', 500, ['live' => true]),
                $text('hero.cta_text', 'Hero button text', ['rules' => ['nullable', 'string', 'max:60']]),
            ]],
            'about' => ['title' => 'About the course', 'context' => 'landing', 'section' => 'about-course', 'icon' => 'book', 'hint' => 'The "About the course" block. Leave a field empty to fall back to the course record.', 'fields' => [
                ['key' => 'about.show', 'label' => 'Show this section', 'type' => 'bool', 'default' => true, 'hint' => 'Turn the whole "About the course" section on or off.'],
                $text('about.eyebrow', 'Eyebrow (English)', ['live' => true, 'hint' => 'Small label above the title. Empty = "About the course".']),
                $text('about.eyebrow_bn', 'Eyebrow (Bangla)', ['live' => true]),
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
}
