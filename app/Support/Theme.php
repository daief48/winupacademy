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
