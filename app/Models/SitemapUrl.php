<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * An extra URL the admin wants in sitemap.xml, on top of the auto-generated
 * home / courses / quizzes / static-page entries (see App\Services\SitemapBuilder).
 */
class SitemapUrl extends Model
{
    public const CACHE_KEY = 'sitemap.custom_urls';

    protected $fillable = ['loc', 'priority', 'changefreq', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'priority' => 'float'];
    }

    /**
     * Active custom URLs, cached and pre-formatted for the sitemap.
     *
     * @return list<array{loc: string, priority: string, freq: string}>
     */
    public static function active(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => self::query()
            ->where('is_active', true)
            ->orderByDesc('priority')
            ->get(['loc', 'priority', 'changefreq'])
            ->map(fn (self $u) => [
                'loc' => $u->loc,
                'priority' => number_format((float) $u->priority, 1, '.', ''),
                'freq' => $u->changefreq,
            ])
            ->all());
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }
}
