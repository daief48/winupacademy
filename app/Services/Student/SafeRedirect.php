<?php

namespace App\Services\Student;

use Illuminate\Http\Request;

/** Accepts only same-site relative paths for post-login redirects (no open redirect). */
class SafeRedirect
{
    public static function path(?string $target): ?string
    {
        if (! is_string($target) || $target === '' || strlen($target) > 2000) {
            return null;
        }
        // Must be a single-slash relative path: reject "//host", "/\host", schemes, control chars and backslashes.
        if ($target[0] !== '/' || (isset($target[1]) && ($target[1] === '/' || $target[1] === '\\'))) {
            return null;
        }
        if (preg_match('/[\x00-\x1F\x7F\\\\]/', $target) || str_contains($target, '://')) {
            return null;
        }

        return $target;
    }

    /** Validated `redirect` input, stored as the session's intended URL when present. */
    public static function rememberFrom(Request $request): void
    {
        if ($path = self::path($request->input('redirect', $request->query('redirect')))) {
            $request->session()->put('url.intended', url($path));
        }
    }
}
