<?php

namespace App\Services\Admin;

/**
 * The editable site settings, grouped for the admin form. Only keys listed here can be written from the admin form.
 * Field ids replace "." with "__" (dots in input names are awkward in PHP/Laravel).
 */
class SettingsSchema
{
    public static function id(string $key): string
    {
        return str_replace('.', '__', $key);
    }

    /** @return array<string, array{title: string, hint?: string, fields: list<array<string, mixed>>}> */
    public static function groups(): array
    {
        $text = fn (string $key, string $label, array $extra = []) => ['key' => $key, 'label' => $label, 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']] + $extra;
        $area = fn (string $key, string $label, int $max = 5000, array $extra = []) => ['key' => $key, 'label' => $label, 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:'.$max]] + $extra;
        $url = fn (string $key, string $label) => ['key' => $key, 'label' => $label, 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255', 'url:https,http']];
        $int = fn (string $key, string $label, int $min, int $max, string $hint) => ['key' => $key, 'label' => $label, 'type' => 'number', 'rules' => ['required', 'integer', "min:$min", "max:$max"], 'hint' => $hint];
        $pay = fn (string $key, string $label) => ['key' => $key, 'label' => $label, 'type' => 'text', 'rules' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()X]{6,20}$/i'], 'hint' => 'The number students send money to. Leave empty to hide this method at checkout.'];

        return [
            'brand' => ['title' => 'Site and contact', 'fields' => [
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
            'landing' => ['title' => 'Landing page', 'fields' => [
                $text('hero.title', 'Hero title'),
                $area('hero.subtitle', 'Hero subtitle', 500),
                $text('hero.cta_text', 'Hero button text', ['rules' => ['nullable', 'string', 'max:60']]),
                $text('about.title', 'About title'),
                $area('about.body', 'About text', 5000),
                ['key' => 'offer.enabled', 'label' => 'Show the offer banner', 'type' => 'bool', 'hint' => 'Display text only. The real price is set on the course.'],
                $text('offer.text', 'Offer text'),
                $text('stats.students', 'Stat: students', ['rules' => ['nullable', 'string', 'max:20']]),
                $text('stats.graduates', 'Stat: graduates', ['rules' => ['nullable', 'string', 'max:20']]),
                $text('stats.years', 'Stat: years', ['rules' => ['nullable', 'string', 'max:20']]),
                $text('instructor.name', 'Instructor name'),
                $text('instructor.title', 'Instructor title'),
                $area('instructor.bio', 'Instructor bio', 2000),
                ['key' => 'instructor.photo', 'label' => 'Instructor photo', 'type' => 'image', 'dir' => 'instructor', 'hint' => 'JPG, PNG or WebP, up to 2 MB. SVG is not accepted.'],
                ['key' => 'partners', 'label' => 'Partners', 'type' => 'partners', 'hint' => 'One per line: Name | logo path (for example NSDA | images/partners/nsda.png). Paths must start with images/ or storage/.'],
            ]],
            'quiz' => ['title' => 'Free quiz limits', 'hint' => 'Premium students are never limited by these; a quiz\'s own "max attempts" still applies.', 'fields' => [
                $int('quiz.guest_attempts_per_quiz', 'Guest attempts per quiz', 0, 50, 'How many times a visitor without an account may take the same quiz.'),
                $int('quiz.guest_quiz_limit', 'Guest quizzes', 0, 50, 'How many different free quizzes a visitor may touch.'),
                $int('quiz.free_user_attempts_per_quiz', 'Free student attempts per quiz', 0, 100, 'Attempts per quiz for signed-in students without premium.'),
            ]],
            'payment' => ['title' => 'Manual payment (bKash / Nagad)', 'fields' => [
                $pay('payment.manual.bkash_number', 'bKash receiving number'),
                $pay('payment.manual.nagad_number', 'Nagad receiving number'),
                $area('payment.manual.instructions', 'Payment instructions', 2000, ['hint' => 'Shown to the student before they submit a TrxID.']),
            ]],
            'policies' => ['title' => 'Policy pages (drafts)', 'hint' => 'Plain text; blank lines separate paragraphs. Have these reviewed before publishing.', 'fields' => [
                ['key' => 'legal.reviewed', 'label' => 'Policies have been reviewed', 'type' => 'bool', 'hint' => 'Hides the "draft, not yet reviewed" banner on the Terms, Privacy and Refund pages.'],
                $area('policy.privacy', 'Privacy policy', 30000),
                $area('policy.terms', 'Terms of service', 30000),
                $area('policy.refund', 'Refund policy', 30000),
            ]],
        ];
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
}
