<?php

namespace App\Support;

use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Anonymous visitor identity for free quiz attempts, kept in an encrypted one-year cookie.
 * Clearing cookies resets guest limits; that is accepted for free content.
 */
class GuestToken
{
    public const COOKIE = 'winup_guest';

    /** The existing token or null. Never creates one. */
    public static function peek(): ?string
    {
        $token = Cookie::queued(self::COOKIE)?->getValue() ?? request()->cookie(self::COOKIE);

        return is_string($token) && strlen($token) === 40 ? $token : null;
    }

    /** The existing token, or a new one queued on the response. Call when creating a guest attempt. */
    public static function current(): string
    {
        if ($token = self::peek()) {
            return $token;
        }

        $token = Str::random(40);
        Cookie::queue(Cookie::make(self::COOKIE, $token, 60 * 24 * 365));

        return $token;
    }
}
