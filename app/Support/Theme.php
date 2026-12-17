<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Runtime theme-colour palettes.
 *
 * Colours live as Tailwind v4 @theme tokens in resources/css/app.css, which compile
 * to CSS custom properties on :root (e.g. --color-brand-600). Every utility resolves
 * to var(--color-...), so the whole site can be recoloured at runtime simply by
 * redefining those variables in a <style> block emitted AFTER the compiled stylesheet.
 *
 * Ocean (the compiled default, blue) emits no override. Crimson (deep red/maroon +
 * orange + gold on cream) overrides the brand and navy ramps and the surface tokens.
 *
 * The admin picks the active theme at admin → Theme colour; the key is stored in the
 * Setting `theme.active` (default 'ocean').
 */
class Theme
{
    /** Setting key holding the active theme key. */
    public const SETTING_KEY = 'theme.active';

    /** The theme that is active when nothing is saved yet (the owner wants Crimson out of the box). */
    public const DEFAULT = 'crimson';

    /** The theme the compiled CSS is built in; it needs no runtime override. */
    public const BASELINE = 'ocean';

    /**
     * Full var→hex map for every theme, including Ocean's compiled defaults.
     * Ocean's values mirror the @theme tokens in app.css so the live preview can
     * paint the real default palette; the head override still skips Ocean entirely.
     *
     * @return array<string, array<string, string>>
     */
    private static function palettes(): array
    {
        return [
            'ocean' => [
                '--color-brand-50' => '#eef5ff',
                '--color-brand-100' => '#d9e8ff',
                '--color-brand-200' => '#bcd7ff',
                '--color-brand-300' => '#8ebcff',
                '--color-brand-400' => '#5497f5',
                '--color-brand-500' => '#2a76ea',
                '--color-brand-600' => '#1363df',
                '--color-brand-700' => '#0f4fb5',
                '--color-brand-800' => '#103f8f',
                '--color-brand-900' => '#0d3270',
                '--color-brand-950' => '#082a5e',
                '--color-navy-50' => '#f0f4fa',
                '--color-navy-100' => '#dce5f3',
                '--color-navy-200' => '#b9cbe6',
                '--color-navy-300' => '#8aa6d1',
                '--color-navy-400' => '#5b80b8',
                '--color-navy-500' => '#3a609b',
                '--color-navy-600' => '#2a4a7d',
                '--color-navy-700' => '#1d3a6a',
                '--color-navy-800' => '#0f3064',
                '--color-navy-900' => '#082a5e',
                '--color-navy-950' => '#051b3e',
                '--color-accent' => '#1e90ff',
                '--color-accent-soft' => '#e6f3ff',
                '--color-sky-glow' => '#5cb3ff',
                '--color-canvas' => '#f4f8ff',
                '--color-line' => '#dce6f5',
                '--color-glow' => '#22d3ee',
                '--color-aurora-end' => '#0b4fb8',
                '--color-aurora-end-soft' => '#0f3a8f',
                '--color-text-grad-end' => '#0e7490',
                '--color-sky-light' => '#bae6fd',
            ],

            // Deep red / maroon + orange + gold on cream.
            // brand ramp: light rose → crimson (#c9184a / #a4133c) → maroon (#6a0f2a).
            //   brand-600 #c9184a = 5.66:1 on white, brand-700 #a4133c darker still — safe for text/links.
            // navy ramp: plum → deep maroon for dark surfaces (sidebar, hero, footer).
            'crimson' => [
                '--color-brand-50' => '#fff1f3',
                '--color-brand-100' => '#ffe1e6',
                '--color-brand-200' => '#fec5ce',
                '--color-brand-300' => '#f99bab',
                '--color-brand-400' => '#f26784',
                '--color-brand-500' => '#e11d48',
                '--color-brand-600' => '#c9184a',
                '--color-brand-700' => '#a4133c',
                '--color-brand-800' => '#800f2f',
                '--color-brand-900' => '#6a0f2a',
                '--color-brand-950' => '#4d0a1e',
                '--color-navy-50' => '#fcf0f3',
                '--color-navy-100' => '#f7dbe1',
                '--color-navy-200' => '#edb6c2',
                '--color-navy-300' => '#dd8599',
                '--color-navy-400' => '#c5536f',
                '--color-navy-500' => '#a3324f',
                '--color-navy-600' => '#83243d',
                '--color-navy-700' => '#6a1c31',
                '--color-navy-800' => '#521527',
                '--color-navy-900' => '#3d0f1e',
                '--color-navy-950' => '#2a0a15',
                '--color-accent' => '#f77f00',
                '--color-accent-soft' => '#ffe9d6',
                '--color-sky-glow' => '#ff9e57',
                '--color-canvas' => '#fdf5ec',
                '--color-line' => '#f0dcd9',
                // Warm decorative accents: every blue glow/gradient becomes orange/red/maroon.
                '--color-glow' => '#ff8c42',            /* warm orange glow (was cyan) */
                '--color-aurora-end' => '#e85d04',      /* deep-orange end of the hero gradient */
                '--color-aurora-end-soft' => '#b31236', /* crimson-red end of the soft gradient */
                '--color-text-grad-end' => '#e85d04',   /* deep-orange tail of on-light headings */
                '--color-sky-light' => '#ffd9b0',       /* pale peach mid of on-dark headings */
                // Warm glow shadows so primary/amber CTAs match the palette.
                '--shadow-glow' => '0 8px 24px -6px rgb(201 24 74 / 0.5), 0 2px 6px rgb(201 24 74 / 0.28)',
            ],

            // Fresh emerald green + warm gold on a soft mint canvas.
            'emerald' => [
                '--color-brand-50' => '#ecfdf5', '--color-brand-100' => '#d1fae5', '--color-brand-200' => '#a7f3d0',
                '--color-brand-300' => '#6ee7b7', '--color-brand-400' => '#34d399', '--color-brand-500' => '#10b981',
                '--color-brand-600' => '#059669', '--color-brand-700' => '#047857', '--color-brand-800' => '#065f46',
                '--color-brand-900' => '#064e3b', '--color-brand-950' => '#022c22',
                '--color-navy-50' => '#eef6f2', '--color-navy-100' => '#d6ebe2', '--color-navy-200' => '#aed7c6',
                '--color-navy-300' => '#78b89f', '--color-navy-400' => '#459175', '--color-navy-500' => '#2b7259',
                '--color-navy-600' => '#1e5b47', '--color-navy-700' => '#164839', '--color-navy-800' => '#0f3a2e',
                '--color-navy-900' => '#0a2c23', '--color-navy-950' => '#061b16',
                '--color-accent' => '#f59e0b', '--color-accent-soft' => '#fef3c7', '--color-sky-glow' => '#fbbf24',
                '--color-canvas' => '#f1faf6', '--color-line' => '#d8ebe2',
                '--color-glow' => '#34d399', '--color-aurora-end' => '#047857', '--color-aurora-end-soft' => '#065f46',
                '--color-text-grad-end' => '#059669', '--color-sky-light' => '#a7f3d0',
                '--shadow-glow' => '0 8px 24px -6px rgb(5 150 105 / 0.5), 0 2px 6px rgb(5 150 105 / 0.28)',
            ],

            // Cool teal / aqua + a bright orange accent on a pale teal canvas.
            'teal' => [
                '--color-brand-50' => '#f0fdfa', '--color-brand-100' => '#ccfbf1', '--color-brand-200' => '#99f6e4',
                '--color-brand-300' => '#5eead4', '--color-brand-400' => '#2dd4bf', '--color-brand-500' => '#14b8a6',
                '--color-brand-600' => '#0d9488', '--color-brand-700' => '#0f766e', '--color-brand-800' => '#115e59',
                '--color-brand-900' => '#134e4a', '--color-brand-950' => '#042f2e',
                '--color-navy-50' => '#eef5f5', '--color-navy-100' => '#d6e9e8', '--color-navy-200' => '#aed4d2',
                '--color-navy-300' => '#79b3b0', '--color-navy-400' => '#468c89', '--color-navy-500' => '#2d6e6b',
                '--color-navy-600' => '#1f5856', '--color-navy-700' => '#184544', '--color-navy-800' => '#113736',
                '--color-navy-900' => '#0b2928', '--color-navy-950' => '#061a19',
                '--color-accent' => '#f97316', '--color-accent-soft' => '#ffedd5', '--color-sky-glow' => '#fb923c',
                '--color-canvas' => '#f0faf9', '--color-line' => '#d6e9e8',
                '--color-glow' => '#2dd4bf', '--color-aurora-end' => '#0f766e', '--color-aurora-end-soft' => '#115e59',
                '--color-text-grad-end' => '#0d9488', '--color-sky-light' => '#99f6e4',
                '--shadow-glow' => '0 8px 24px -6px rgb(13 148 136 / 0.5), 0 2px 6px rgb(13 148 136 / 0.28)',
            ],

            // Deep indigo / periwinkle + a violet accent on a cool white canvas.
            'indigo' => [
                '--color-brand-50' => '#eef2ff', '--color-brand-100' => '#e0e7ff', '--color-brand-200' => '#c7d2fe',
                '--color-brand-300' => '#a5b4fc', '--color-brand-400' => '#818cf8', '--color-brand-500' => '#6366f1',
                '--color-brand-600' => '#4f46e5', '--color-brand-700' => '#4338ca', '--color-brand-800' => '#3730a3',
                '--color-brand-900' => '#312e81', '--color-brand-950' => '#1e1b4b',
                '--color-navy-50' => '#eef0f7', '--color-navy-100' => '#dadef0', '--color-navy-200' => '#b7bfe0',
                '--color-navy-300' => '#8b97cb', '--color-navy-400' => '#5f6fb0', '--color-navy-500' => '#434f93',
                '--color-navy-600' => '#333d78', '--color-navy-700' => '#283163', '--color-navy-800' => '#1f2650',
                '--color-navy-900' => '#171c3c', '--color-navy-950' => '#0d1026',
                '--color-accent' => '#8b5cf6', '--color-accent-soft' => '#ede9fe', '--color-sky-glow' => '#a78bfa',
                '--color-canvas' => '#f3f4fb', '--color-line' => '#dcdff0',
                '--color-glow' => '#818cf8', '--color-aurora-end' => '#4338ca', '--color-aurora-end-soft' => '#3730a3',
                '--color-text-grad-end' => '#6366f1', '--color-sky-light' => '#c7d2fe',
                '--shadow-glow' => '0 8px 24px -6px rgb(79 70 229 / 0.5), 0 2px 6px rgb(79 70 229 / 0.28)',
            ],

            // Rich purple / violet + a pink accent on a soft lilac canvas.
            'violet' => [
                '--color-brand-50' => '#faf5ff', '--color-brand-100' => '#f3e8ff', '--color-brand-200' => '#e9d5ff',
                '--color-brand-300' => '#d8b4fe', '--color-brand-400' => '#c084fc', '--color-brand-500' => '#a855f7',
                '--color-brand-600' => '#9333ea', '--color-brand-700' => '#7e22ce', '--color-brand-800' => '#6b21a8',
                '--color-brand-900' => '#581c87', '--color-brand-950' => '#3b0764',
                '--color-navy-50' => '#f4eef8', '--color-navy-100' => '#e7d9f0', '--color-navy-200' => '#cfb3e0',
                '--color-navy-300' => '#ad7fc9', '--color-navy-400' => '#8c4fb0', '--color-navy-500' => '#6f3194',
                '--color-navy-600' => '#592577', '--color-navy-700' => '#471d60', '--color-navy-800' => '#37174b',
                '--color-navy-900' => '#281036', '--color-navy-950' => '#190a22',
                '--color-accent' => '#ec4899', '--color-accent-soft' => '#fce7f3', '--color-sky-glow' => '#f472b6',
                '--color-canvas' => '#f9f4fc', '--color-line' => '#e8dcf2',
                '--color-glow' => '#c084fc', '--color-aurora-end' => '#7e22ce', '--color-aurora-end-soft' => '#6b21a8',
                '--color-text-grad-end' => '#9333ea', '--color-sky-light' => '#e9d5ff',
                '--shadow-glow' => '0 8px 24px -6px rgb(147 51 234 / 0.5), 0 2px 6px rgb(147 51 234 / 0.28)',
            ],

            // Vivid magenta / fuchsia + a gold accent on a pale pink canvas.
            'fuchsia' => [
                '--color-brand-50' => '#fdf4ff', '--color-brand-100' => '#fae8ff', '--color-brand-200' => '#f5d0fe',
                '--color-brand-300' => '#f0abfc', '--color-brand-400' => '#e879f9', '--color-brand-500' => '#d946ef',
                '--color-brand-600' => '#c026d3', '--color-brand-700' => '#a21caf', '--color-brand-800' => '#86198f',
                '--color-brand-900' => '#701a75', '--color-brand-950' => '#4a044e',
                '--color-navy-50' => '#f6eef6', '--color-navy-100' => '#ecd9ec', '--color-navy-200' => '#d9b3d9',
                '--color-navy-300' => '#bf7fbf', '--color-navy-400' => '#a24fa2', '--color-navy-500' => '#863186',
                '--color-navy-600' => '#6d256d', '--color-navy-700' => '#581d58', '--color-navy-800' => '#451745',
                '--color-navy-900' => '#321032', '--color-navy-950' => '#200a20',
                '--color-accent' => '#f59e0b', '--color-accent-soft' => '#fef3c7', '--color-sky-glow' => '#fbbf24',
                '--color-canvas' => '#fdf4fd', '--color-line' => '#efdcef',
                '--color-glow' => '#e879f9', '--color-aurora-end' => '#a21caf', '--color-aurora-end-soft' => '#86198f',
                '--color-text-grad-end' => '#c026d3', '--color-sky-light' => '#f5d0fe',
                '--shadow-glow' => '0 8px 24px -6px rgb(192 38 211 / 0.5), 0 2px 6px rgb(192 38 211 / 0.28)',
            ],

            // Warm orange / coral + a pink accent on a light peach canvas.
            'sunset' => [
                '--color-brand-50' => '#fff7ed', '--color-brand-100' => '#ffedd5', '--color-brand-200' => '#fed7aa',
                '--color-brand-300' => '#fdba74', '--color-brand-400' => '#fb923c', '--color-brand-500' => '#f97316',
                '--color-brand-600' => '#ea580c', '--color-brand-700' => '#c2410c', '--color-brand-800' => '#9a3412',
                '--color-brand-900' => '#7c2d12', '--color-brand-950' => '#431407',
                '--color-navy-50' => '#f7f0ec', '--color-navy-100' => '#efddd3', '--color-navy-200' => '#dcb9a6',
                '--color-navy-300' => '#c48e72', '--color-navy-400' => '#a56a45', '--color-navy-500' => '#854f30',
                '--color-navy-600' => '#6d3f26', '--color-navy-700' => '#58321e', '--color-navy-800' => '#452718',
                '--color-navy-900' => '#331c11', '--color-navy-950' => '#20110a',
                '--color-accent' => '#ec4899', '--color-accent-soft' => '#fce7f3', '--color-sky-glow' => '#f472b6',
                '--color-canvas' => '#fff6ee', '--color-line' => '#f3e2d5',
                '--color-glow' => '#fb923c', '--color-aurora-end' => '#c2410c', '--color-aurora-end-soft' => '#9a3412',
                '--color-text-grad-end' => '#ea580c', '--color-sky-light' => '#fed7aa',
                '--shadow-glow' => '0 8px 24px -6px rgb(234 88 12 / 0.5), 0 2px 6px rgb(234 88 12 / 0.28)',
            ],

            // Golden amber / honey + a red accent on a warm cream canvas.
            'amber' => [
                '--color-brand-50' => '#fffbeb', '--color-brand-100' => '#fef3c7', '--color-brand-200' => '#fde68a',
                '--color-brand-300' => '#fcd34d', '--color-brand-400' => '#fbbf24', '--color-brand-500' => '#f59e0b',
                '--color-brand-600' => '#d97706', '--color-brand-700' => '#b45309', '--color-brand-800' => '#92400e',
                '--color-brand-900' => '#78350f', '--color-brand-950' => '#451a03',
                '--color-navy-50' => '#f6f1ea', '--color-navy-100' => '#ebe0d0', '--color-navy-200' => '#d6c1a3',
                '--color-navy-300' => '#bd9b70', '--color-navy-400' => '#9c7238', '--color-navy-500' => '#7e5a28',
                '--color-navy-600' => '#674a20', '--color-navy-700' => '#533b1a', '--color-navy-800' => '#412e14',
                '--color-navy-900' => '#30220f', '--color-navy-950' => '#1e1508',
                '--color-accent' => '#dc2626', '--color-accent-soft' => '#fee2e2', '--color-sky-glow' => '#f87171',
                '--color-canvas' => '#fffbf0', '--color-line' => '#f0e6d2',
                '--color-glow' => '#fbbf24', '--color-aurora-end' => '#b45309', '--color-aurora-end-soft' => '#92400e',
                '--color-text-grad-end' => '#d97706', '--color-sky-light' => '#fde68a',
                '--shadow-glow' => '0 8px 24px -6px rgb(217 119 6 / 0.5), 0 2px 6px rgb(217 119 6 / 0.28)',
            ],

            // Modern charcoal / slate-grey + a crisp emerald accent (neutral, professional).
            'slate' => [
                '--color-brand-50' => '#f1f5f9', '--color-brand-100' => '#e2e8f0', '--color-brand-200' => '#cbd5e1',
                '--color-brand-300' => '#94a3b8', '--color-brand-400' => '#64748b', '--color-brand-500' => '#475569',
                '--color-brand-600' => '#334155', '--color-brand-700' => '#1e293b', '--color-brand-800' => '#172033',
                '--color-brand-900' => '#0f172a', '--color-brand-950' => '#020617',
                '--color-navy-50' => '#f8fafc', '--color-navy-100' => '#f1f5f9', '--color-navy-200' => '#e2e8f0',
                '--color-navy-300' => '#cbd5e1', '--color-navy-400' => '#94a3b8', '--color-navy-500' => '#64748b',
                '--color-navy-600' => '#475569', '--color-navy-700' => '#334155', '--color-navy-800' => '#1e293b',
                '--color-navy-900' => '#0f172a', '--color-navy-950' => '#020617',
                '--color-accent' => '#10b981', '--color-accent-soft' => '#d1fae5', '--color-sky-glow' => '#34d399',
                '--color-canvas' => '#f8fafc', '--color-line' => '#e2e8f0',
                '--color-glow' => '#34d399', '--color-aurora-end' => '#334155', '--color-aurora-end-soft' => '#1e293b',
                '--color-text-grad-end' => '#0f766e', '--color-sky-light' => '#cbd5e1',
                '--shadow-glow' => '0 8px 24px -6px rgb(51 65 85 / 0.5), 0 2px 6px rgb(51 65 85 / 0.28)',
            ],
        ];
    }

    /**
     * Theme metadata for the admin page: key, label, description, and representative swatches.
     *
     * @return array<int, array{key: string, label: string, description: string, swatches: array<string, string>, vars: array<string, string>}>
     */
    public static function all(): array
    {
        $palettes = self::palettes();

        $meta = [
            'ocean' => [
                'label' => 'Ocean',
                'description' => 'The default Winup blue — electric blue on a cool navy and white canvas.',
            ],
            'crimson' => [
                'label' => 'Crimson',
                'description' => 'Deep maroon and crimson with warm orange and gold accents on a cream canvas.',
            ],
            'emerald' => [
                'label' => 'Emerald',
                'description' => 'Fresh emerald green with a warm gold accent on a soft mint canvas.',
            ],
            'teal' => [
                'label' => 'Teal',
                'description' => 'Cool teal and aqua with a bright orange accent on a pale teal canvas.',
            ],
            'indigo' => [
                'label' => 'Indigo',
                'description' => 'Deep indigo and periwinkle with a violet accent on a cool white canvas.',
            ],
            'violet' => [
                'label' => 'Violet',
                'description' => 'Rich purple and violet with a pink accent on a soft lilac canvas.',
            ],
            'fuchsia' => [
                'label' => 'Fuchsia',
                'description' => 'Vivid magenta and fuchsia with a gold accent on a pale pink canvas.',
            ],
            'sunset' => [
                'label' => 'Sunset',
                'description' => 'Warm orange and coral with a pink accent on a light peach canvas.',
            ],
            'amber' => [
                'label' => 'Amber',
                'description' => 'Golden amber and honey with a red accent on a warm cream canvas.',
            ],
            'slate' => [
                'label' => 'Graphite',
                'description' => 'Modern charcoal and slate-grey with a crisp emerald accent.',
            ],
        ];

        $themes = [];
        foreach ($palettes as $key => $vars) {
            $themes[] = [
                'key' => $key,
                'label' => $meta[$key]['label'] ?? ucfirst($key),
                'description' => $meta[$key]['description'] ?? '',
                'swatches' => [
                    'dark' => $vars['--color-navy-900'],
                    'primary' => $vars['--color-brand-600'],
                    'accent' => $vars['--color-accent'],
                    'canvas' => $vars['--color-canvas'],
                ],
                'vars' => $vars,
            ];
        }

        return $themes;
    }

    /** The full var→hex map used by the live preview for a given theme (Ocean included). */
    public static function previewVars(string $key): array
    {
        return self::palettes()[$key] ?? self::palettes()[self::DEFAULT];
    }

    /** True when $key is a known theme. */
    public static function isValid(string $key): bool
    {
        return array_key_exists($key, self::palettes());
    }

    /** The active theme key from settings, falling back to the default. */
    public static function active(): string
    {
        $key = (string) Setting::get(self::SETTING_KEY, self::DEFAULT);

        return self::isValid($key) ? $key : self::DEFAULT;
    }

    /**
     * The var→hex override map for a theme. Empty for the BASELINE (Ocean) theme the CSS is compiled
     * in, so no runtime override is emitted when Ocean is active; every other theme emits its palette.
     */
    public static function cssVars(string $key): array
    {
        return $key === self::BASELINE ? [] : (self::palettes()[$key] ?? []);
    }

    /** Render a var→hex map as a `:root{ --color-...:#...; }` CSS string. */
    public static function cssFor(string $key): string
    {
        $vars = self::cssVars($key);
        if ($vars === []) {
            return '';
        }

        $declarations = '';
        foreach ($vars as $name => $value) {
            $declarations .= $name.':'.$value.';';
        }

        return ':root{'.$declarations.'}';
    }

    /** CSS override for the currently active theme ('' for Ocean). */
    public static function activeCss(): string
    {
        return self::cssFor(self::active());
    }
}
