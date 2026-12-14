<?php

namespace App\Services\Admin;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores uploaded PDF documents on the PRIVATE `local` disk under pdfs/ with random names. The path
 * is NOT web-accessible: documents are served inline through a gated controller (view-only), never
 * linked directly, so a paid document cannot be fetched or downloaded without access.
 */
class PdfUploader
{
    public const DISK = 'local';

    public const RULES = ['file', 'mimetypes:application/pdf', 'mimes:pdf', 'max:30720']; // 30 MB

    public static function store(UploadedFile $file): string
    {
        $name = Str::random(40).'.pdf';
        Storage::disk(self::DISK)->putFileAs('pdfs', $file, $name);

        return "pdfs/{$name}";
    }

    /** Delete only files this uploader created (never anything outside pdfs/). */
    public static function delete(?string $path): void
    {
        if (! $path || ! preg_match('#^pdfs/[A-Za-z0-9]+\.pdf$#', $path)) {
            return;
        }
        Storage::disk(self::DISK)->delete($path);
    }

    public static function exists(?string $path): bool
    {
        return $path !== null && preg_match('#^pdfs/[A-Za-z0-9]+\.pdf$#', $path) === 1
            && Storage::disk(self::DISK)->exists($path);
    }
}
