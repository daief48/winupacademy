<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * A 301/302 redirect from an old path to a new path or URL. Applied by the
 * ApplyRedirects middleware on every public request (admin and API are skipped).
 */
class Redirect extends Model
{
    public const CACHE_KEY = 'redirects.map';

    protected $fillable = ['from_path', 'to_url', 'status_code', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'status_code' => 'integer'];
    }

    /**
     * Active redirect map: [from_path => ['to' => url, 'code' => 301|302]], cached as one array.
     *
     * @return array<string, array{to: string, code: int}>
     */
    public static function map(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => self::query()
            ->where('is_active', true)
            ->get(['from_path', 'to_url', 'status_code'])
            ->mapWithKeys(fn (self $r) => [$r->from_path => ['to' => $r->to_url, 'code' => $r->status_code]])
            ->all());
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }
}
