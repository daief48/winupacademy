<?php

namespace App\Exceptions;

use RuntimeException;

/** A coupon cannot be applied. The message is safe to show to the buyer. */
class CouponException extends RuntimeException {}
