<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Course;

/** Immutable price breakdown. Decimal strings ("2500.00") are ready for Order::forceCreate(). */
final class PriceQuote
{
    public function __construct(
        public readonly Course $course,
        public readonly string $subtotal,
        public readonly string $discount,
        public readonly string $total,
        public readonly ?Coupon $coupon = null,
    ) {}

    public function isFree(): bool
    {
        return (float) $this->total <= 0;
    }
}
