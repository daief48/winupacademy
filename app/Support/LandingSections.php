<?php

namespace App\Support;

use App\Models\Setting;

/**
 * The home (customer-facing) landing page is built from an ordered list of sections. The admin can
 * turn each one on or off from admin → Landing content → Section visibility; this class is the single
 * source of truth for the section list and whether each is currently shown.
 *
 * Visibility is stored per section in the Setting `landing.section.<key>.visible` (default true), so a
 * brand-new site shows every section until the admin changes it.
 */
class LandingSections
{
    /**
     * key => [label, description]. The key is the Blade partial under public/sections/ and the order
     * here is the order the sections render in on the home page.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const SECTIONS = [
        'hero' => ['Hero banner', 'The headline and main call-to-action at the very top of the home page.'],
        'partners' => ['Partners strip', 'The row of partner / brand logos.'],
        'instructor' => ['Instructor', 'The instructor introduction block.'],
        'testimonials' => ['Testimonials', 'Student reviews and ratings.'],
        'courses-list' => ['Courses', 'The grid of published courses.'],
        'quizzes' => ['Quizzes', 'The featured quizzes and mock tests.'],
        'compare' => ['Why choose us', 'The comparison / “why choose us” section.'],
        'faq' => ['FAQ', 'Frequently asked questions.'],
        'contact' => ['Contact', 'Contact details and the enquiry form.'],
    ];

    /** The Setting key holding a section's visibility flag. */
    public static function settingKey(string $key): string
    {
        return 'landing.section.'.$key.'.visible';
    }

    /** True when the section should render on the home page (defaults to visible). */
    public static function visible(string $key): bool
    {
        return (bool) Setting::get(self::settingKey($key), true);
    }

    /** All section keys in render order. */
    public static function keys(): array
    {
        return array_keys(self::SECTIONS);
    }

    /**
     * The sections for the admin toggle page, in order.
     *
     * @return list<array{key: string, label: string, description: string, visible: bool}>
     */
    public static function all(): array
    {
        $out = [];
        foreach (self::SECTIONS as $key => [$label, $description]) {
            $out[] = [
                'key' => $key,
                'label' => $label,
                'description' => $description,
                'visible' => self::visible($key),
            ];
        }

        return $out;
    }
}
