<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\SitemapBuilder;

class SeoController extends Controller
{
    public function sitemap()
    {
        return response(SitemapBuilder::xml(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots()
    {
        // Admin-defined robots.txt (admin → SEO → robots.txt) wins; a Sitemap line is appended if missing.
        $custom = trim((string) Setting::get('seo.robots', ''));
        if ($custom !== '') {
            if (! str_contains(strtolower($custom), 'sitemap:')) {
                $custom .= "\n\nSitemap: ".route('sitemap');
            }

            return response($custom."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        return response(self::defaultRobots()."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** The default robots.txt: allow the public site, block admin and private areas, point at the sitemap. */
    public static function defaultRobots(): string
    {
        return implode("\n", [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /dashboard',
            'Disallow: /checkout',
            'Disallow: /orders',
            'Disallow: /payment',
            'Disallow: /attempts',
            'Disallow: /dashboard',
            'Disallow: /quiz-orders',
            'Disallow: /login',
            '',
            'Sitemap: '.route('sitemap'),
        ]);
    }
}
