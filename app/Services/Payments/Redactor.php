<?php

namespace App\Services\Payments;

/** Strips secrets/tokens from gateway payloads before they are stored or logged. */
class Redactor
{
    private const PATTERN = '/pass|secret|token|key|signature|authorization|sensitive|credential|card|cvv|pin/i';

    /** @param array<mixed> $data @return array<mixed> */
    public static function clean(array $data): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            if (is_string($k) && preg_match(self::PATTERN, $k)) {
                $out[$k] = '[redacted]';
            } elseif (is_array($v)) {
                $out[$k] = self::clean($v);
            } else {
                $out[$k] = $v;
            }
        }

        return $out;
    }
}
