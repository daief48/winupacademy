<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Resolves the site logo and browser-tab favicon from the admin-editable
 * settings (brand.logo, brand.favicon), falling back to the bundled default
 * when none is uploaded. Results are memoised per request so the many places
 * that show the logo only read the setting once.
 */
class Brand
{
    private const DEFAULT = 'images/brand/logo.png';

    private static ?string $logo = null;

    private static ?string $favicon = null;

    /** Absolute URL of the site logo, for the header, footer and auth screens. */
    public static function logo(): string
    {
        return self::$logo ??= asset(self::logoPath());
    }

    /** Absolute URL of the favicon (falls back to the logo when none is set). */
    public static function favicon(): string
    {
        return self::$favicon ??= asset(self::faviconPath());
    }

    /** MIME type for the favicon <link>, derived from its extension ('' if unknown). */
    public static function faviconType(): string
    {
        return match (strtolower(pathinfo(self::faviconPath(), PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            'jpg', 'jpeg' => 'image/jpeg',
            'ico' => 'image/x-icon',
            'svg' => 'image/svg+xml',
            default => '',
        };
    }

    private static function logoPath(): string
    {
        return ((string) Setting::get('brand.logo')) ?: self::DEFAULT;
    }

    private static function faviconPath(): string
    {
        return ((string) Setting::get('brand.favicon')) ?: self::logoPath();
    }
}
