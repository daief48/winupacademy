<?php

namespace App\Services;

use App\Enums\CouponType;
use App\Exceptions\CouponException;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\User;
use App\Support\Money;

class PricingService
{
    /** True when discount_price is set, lower than price, and the discount window has not ended. */
    public function isDiscountActive(Course $course): bool
    {
        if ($course->discount_price === null) {
            return false;
        }
        if (Money::toPaisa($course->discount_price) >= Money::toPaisa($course->price)) {
            return false;
        }

        return $course->discount_ends_at === null || $course->discount_ends_at->isFuture();
    }

    /** Price the buyer pays before any coupon, as a decimal string ("2500.00"). */
    public function currentPrice(Course $course): string
    {
        return $this->isDiscountActive($course)
            ? Money::fromPaisa(Money::toPaisa($course->discount_price))
            : Money::fromPaisa(Money::toPaisa($course->price));
    }

    /** Whole-number percentage saved by the active course discount (0 when none). */
    public function discountPercent(Course $course): int
    {
        if (! $this->isDiscountActive($course)) {
            return 0;
        }
        $price = Money::toPaisa($course->price);

        return $price > 0 ? (int) round(($price - Money::toPaisa($course->discount_price)) / $price * 100) : 0;
    }

    /**
     * @throws CouponException with a buyer-safe message
     */
    public function validateCoupon(string $code, Course $course, ?User $user = null): Coupon
    {
        $coupon = Coupon::where('code', Coupon::normaliseCode($code))->first();

        if (! $coupon || ! $coupon->is_active) {
            throw new CouponException('This coupon code is not valid.');
        }
        if ($coupon->starts_at && $coupon->starts_at->isFuture()) {
            throw new CouponException('This coupon is not active yet.');
        }
        if ($coupon->expires_at && $coupon->expires_at->isPast()) {
            throw new CouponException('This coupon has expired.');
        }
        if ($coupon->course_id !== null && $coupon->course_id !== $course->id) {
            throw new CouponException('This coupon does not apply to this course.');
        }
        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            throw new CouponException('This coupon has reached its usage limit.');
        }
        if ($coupon->min_amount !== null
            && Money::toPaisa($this->currentPrice($course)) < Money::toPaisa($coupon->min_amount)) {
            throw new CouponException('This order is below the minimum amount for this coupon.');
        }
        if ($user && $coupon->per_user_limit !== null) {
            $used = $coupon->orders()->where('user_id', $user->id)->whereNotNull('coupon_counted_at')->count();
            if ($used >= $coupon->per_user_limit) {
                throw new CouponException('You have already used this coupon.');
            }
        }

        return $coupon;
    }

    /** Coupon discount in paisa for a given subtotal in paisa; never more than the subtotal. */
    public function couponDiscountPaisa(Coupon $coupon, int $subtotalPaisa): int
    {
        $discount = match ($coupon->type) {
            CouponType::Percent => (int) round($subtotalPaisa * min((float) $coupon->value, 100) / 100),
            CouponType::Fixed => Money::toPaisa($coupon->value),
        };

        if ($coupon->max_discount !== null) {
            $discount = min($discount, Money::toPaisa($coupon->max_discount));
        }

        return max(0, min($discount, $subtotalPaisa));
    }

    /**
     * Full breakdown for checkout. Pass a coupon code to validate and apply it.
     *
     * @throws CouponException
     */
    public function quote(Course $course, ?string $couponCode = null, ?User $user = null): PriceQuote
    {
        $subtotal = Money::toPaisa($this->currentPrice($course));
        $coupon = filled($couponCode) ? $this->validateCoupon($couponCode, $course, $user) : null;
        $discount = $coupon ? $this->couponDiscountPaisa($coupon, $subtotal) : 0;

        return new PriceQuote(
            $course,
            Money::fromPaisa($subtotal),
            Money::fromPaisa($discount),
            Money::fromPaisa($subtotal - $discount),
            $coupon,
        );
    }
}
