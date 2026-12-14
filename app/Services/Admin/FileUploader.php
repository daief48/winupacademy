<?php

namespace App\Services\Admin;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores a validated document (currently PDF) on the `public` disk under uploads/<dir> with a random
 * name. Returns a path relative to public/ ("storage/uploads/...") usable with asset().
 */
class FileUploader
{
    public const PDF_RULES = ['file', 'mimes:pdf', 'max:10240']; // up to 10 MB

    public static function storePdf(UploadedFile $file, string $dir): string
    {
        $dir = preg_replace('/[^a-z0-9_-]/i', '', $dir) ?: 'misc';
        $name = Str::random(40).'.pdf';
        Storage::disk('public')->putFileAs("uploads/{$dir}", $file, $name);

        return "storage/uploads/{$dir}/{$name}";
    }

    /** Delete only files this uploader created (never seeded assets, never outside uploads/). */
    public static function delete(?string $path): void
    {
        if (! $path || ! preg_match('#^storage/uploads/[a-z0-9_-]+/[A-Za-z0-9]+\.pdf$#', $path)) {
            return;
        }
        Storage::disk('public')->delete(Str::after($path, 'storage/'));
    }
}
