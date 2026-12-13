<?php

namespace App\Services;

use App\Enums\QuizAccess;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\SitemapUrl;

/**
 * Builds sitemap.xml from the auto entries (home, courses, quizzes, static pages,
 * each published course and free quiz) plus the admin's custom URLs. Shared by the
 * public /sitemap.xml route and the admin Sitemap page, so both always agree.
 */
class SitemapBuilder
{
    /**
     * Auto entries only (everything except the admin's custom URLs).
     *
     * @return list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}>
     */
    public static function autoUrls(): array
    {
        $urls = [
            [route('home'), null, 'daily', '1.0'],
            [route('courses.index'), null, 'daily', '0.9'],
            [route('quizzes.index'), null, 'weekly', '0.7'],
            [route('about'), null, 'monthly', '0.5'],
            [route('faq'), null, 'monthly', '0.5'],
            [route('contact'), null, 'monthly', '0.5'],
            [route('terms'), null, 'yearly', '0.3'],
            [route('privacy'), null, 'yearly', '0.3'],
            [route('refund-policy'), null, 'yearly', '0.3'],
        ];
        foreach (Course::published()->get() as $course) {
            $urls[] = [route('courses.show', $course), optional($course->updated_at)->toDateString(), 'weekly', '0.9'];
        }
        foreach (Quiz::published()->where('access', QuizAccess::Free)->get() as $quiz) {
            $urls[] = [route('quizzes.show', $quiz), optional($quiz->updated_at)->toDateString(), 'weekly', '0.6'];
        }

        return array_map(fn ($u) => ['loc' => $u[0], 'lastmod' => $u[1], 'changefreq' => $u[2], 'priority' => $u[3]], $urls);
    }

    /**
     * The admin's custom URLs, resolved to absolute locations.
     *
     * @return list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}>
     */
    public static function customUrls(): array
    {
        $base = rtrim(config('app.url') ?: url('/'), '/');

        return array_map(fn ($u) => [
            'loc' => str_starts_with($u['loc'], 'http') ? $u['loc'] : $base.$u['loc'],
            'lastmod' => null,
            'changefreq' => $u['freq'],
            'priority' => $u['priority'],
        ], SitemapUrl::active());
    }

    /**
     * All sitemap entries, de-duplicated by location. A custom URL for a path that is
     * already generated automatically overrides the auto entry (so an admin can, for
     * example, raise its priority) instead of listing the same page twice.
     *
     * @return list<array{loc: string, lastmod: ?string, changefreq: string, priority: string}>
     */
    public static function urls(): array
    {
        $byLoc = [];
        foreach ([...self::autoUrls(), ...self::customUrls()] as $u) {
            $byLoc[rtrim($u['loc'], '/')] = $u;
        }

        return array_values($byLoc);
    }

    public static function xml(): string
    {
        $today = now()->toDateString();
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach (self::urls() as $u) {
            $loc = htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $lastmod = $u['lastmod'] ?: $today;
            $xml .= "  <url>\n    <loc>{$loc}</loc>\n    <lastmod>{$lastmod}</lastmod>\n    <changefreq>{$u['changefreq']}</changefreq>\n    <priority>{$u['priority']}</priority>\n  </url>\n";
        }

        return $xml.'</urlset>';
    }
}
