<?php

namespace App\Enums;

enum PaymentGateway: string
{
    case Bkash = 'bkash';
    case Nagad = 'nagad';
    case Sslcommerz = 'sslcommerz';
    case ManualBkash = 'manual_bkash';
    case ManualNagad = 'manual_nagad';
    case Sandbox = 'sandbox';
    case Free = 'free';

    public function label(): string
    {
        return match ($this) {
            self::Bkash => 'bKash',
            self::Nagad => 'Nagad',
            self::Sslcommerz => 'SSLCommerz',
            self::ManualBkash => 'bKash (Send Money)',
            self::ManualNagad => 'Nagad (Send Money)',
            self::Sandbox => 'Sandbox (test)',
            self::Free => 'Free (100% discount)',
        };
    }
}
