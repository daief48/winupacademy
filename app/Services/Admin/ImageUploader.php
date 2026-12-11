<?php

namespace App\Services\Admin;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores validated raster images on the `public` disk under uploads/<dir> with random names.
 * Returns a path relative to public/ ("storage/uploads/..."), usable with asset().
 */
class ImageUploader
{
    public const RULES = ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];

    public static function store(UploadedFile $file, string $dir): string
    {
        $dir = preg_replace('/[^a-z0-9_-]/i', '', $dir) ?: 'misc';
        $ext = match ($file->getMimeType()) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $name = Str::random(40).'.'.$ext;
        Storage::disk('public')->putFileAs("uploads/{$dir}", $file, $name);

        return "storage/uploads/{$dir}/{$name}";
    }

    /** Delete only files this uploader created (never seeded assets, never outside uploads/). */
    public static function delete(?string $path): void
    {
        if (! $path || ! preg_match('#^storage/uploads/[a-z0-9_-]+/[A-Za-z0-9]+\.(jpg|png|webp)$#', $path)) {
            return;
        }
        Storage::disk('public')->delete(Str::after($path, 'storage/'));
    }
}
