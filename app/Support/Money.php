<?php

namespace App\Support;

/** BDT helpers. ext-intl is not available, so never use Illuminate\Support\Number. */
class Money
{
    /** Money::format('2500.00') => "৳2,500" */
    public static function format(int|float|string|null $amount): string
    {
        $paisa = self::toPaisa($amount);
        $sign = $paisa < 0 ? '-' : '';

        return $sign.'৳'.number_format(abs($paisa) / 100, abs($paisa) % 100 === 0 ? 0 : 2);
    }

    /** Integer paisa, so arithmetic and comparisons are exact. */
    public static function toPaisa(int|float|string|null $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    public static function fromPaisa(int $paisa): string
    {
        return number_format($paisa / 100, 2, '.', '');
    }
}
