<?php

namespace App\Services\Admin;

/** Masks secrets and card data in gateway payloads before they are shown to staff. */
class PayloadRedactor
{
    private const SENSITIVE = '/pass|secret|token|key|auth|signature|sign|cred|cvv|cvc|pin|card|otp|hash|bearer|store_id|merchant/i';

    public static function redact(mixed $data, int $depth = 0): mixed
    {
        if ($depth > 8) {
            return '[truncated]';
        }
        if (is_array($data)) {
            $out = [];
            foreach ($data as $key => $value) {
                $out[$key] = is_string($key) && preg_match(self::SENSITIVE, $key) ? '[redacted]' : self::redact($value, $depth + 1);
            }

            return $out;
        }
        if (is_string($data) && mb_strlen($data) > 500) {
            return mb_substr($data, 0, 500).'... [truncated]';
        }

        return $data;
    }
}
