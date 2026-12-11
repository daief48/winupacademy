<?php

namespace App\Exceptions;

use RuntimeException;

/** An order could not be fulfilled with the given payment. Not shown to buyers verbatim. */
class FulfilmentException extends RuntimeException
{
    public static function paymentOrderMismatch(): self
    {
        return new self('The payment does not belong to this order.');
    }

    public static function amountMismatch(): self
    {
        return new self('The payment amount or currency does not cover the order total; flagged for review.');
    }

    public static function couponLimitReached(): self
    {
        return new self('The coupon usage limit was reached before this payment settled; flagged for admin review.');
    }

    public static function orderRefunded(): self
    {
        return new self('A refunded order cannot be fulfilled again.');
    }
}
