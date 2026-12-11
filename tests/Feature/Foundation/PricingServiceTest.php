<?php

namespace Tests\Feature\Foundation;

use App\Exceptions\CouponException;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Order;
use App\Models\User;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PricingServiceTest extends TestCase
{
    use RefreshDatabase;

    private PricingService $pricing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pricing = new PricingService;
    }

    public function test_current_price_uses_discount_only_inside_its_window(): void
    {
        $plain = Course::factory()->create(['price' => 5000]);
        $open = Course::factory()->discounted(2500)->create(['price' => 5000]);
        $future = Course::factory()->discounted(2500)->create(['price' => 5000, 'discount_ends_at' => now()->addDay()]);
        $ended = Course::factory()->discounted(2500)->create(['price' => 5000, 'discount_ends_at' => now()->subMinute()]);
        $silly = Course::factory()->create(['price' => 5000, 'discount_price' => 6000]);

        $this->assertSame('5000.00', $this->pricing->currentPrice($plain));
        $this->assertSame('2500.00', $this->pricing->currentPrice($open));
        $this->assertSame('2500.00', $this->pricing->currentPrice($future));
        $this->assertSame('5000.00', $this->pricing->currentPrice($ended));
        $this->assertSame('5000.00', $this->pricing->currentPrice($silly));
        $this->assertSame(50, $this->pricing->discountPercent($open));
        $this->assertSame(0, $this->pricing->discountPercent($ended));
    }

    public function test_percent_coupon_applies_to_the_discounted_price_and_is_case_insensitive(): void
    {
        $course = Course::factory()->discounted(2500)->create();
        Coupon::factory()->create(['code' => 'WINUP10']);

        $quote = $this->pricing->quote($course, ' winup10 ');

        $this->assertSame('2500.00', $quote->subtotal);
        $this->assertSame('250.00', $quote->discount);
        $this->assertSame('2250.00', $quote->total);
        $this->assertSame('WINUP10', $quote->coupon->code);
    }

    public function test_fixed_coupon_is_capped_at_the_subtotal_and_max_discount_is_honoured(): void
    {
        $course = Course::factory()->create(['price' => 1000]);
        Coupon::factory()->fixed(5000)->create(['code' => 'BIG']);
        Coupon::factory()->create(['code' => 'CAPPED', 'value' => 50, 'max_discount' => 100]);

        $this->assertSame('0.00', $this->pricing->quote($course, 'BIG')->total);
        $this->assertTrue($this->pricing->quote($course, 'BIG')->isFree());
        $this->assertSame('900.00', $this->pricing->quote($course, 'CAPPED')->total);
    }

    public function test_no_coupon_means_no_discount(): void
    {
        $quote = $this->pricing->quote(Course::factory()->create(['price' => 5000]));

        $this->assertSame('5000.00', $quote->total);
        $this->assertSame('0.00', $quote->discount);
        $this->assertNull($quote->coupon);
    }

    #[DataProvider('badCoupons')]
    public function test_invalid_coupons_are_rejected(\Closure $state, string $message): void
    {
        $course = Course::factory()->create(['price' => 5000]);
        Coupon::factory()->create(array_merge(['code' => 'BAD'], $state($course)));

        $this->expectException(CouponException::class);
        $this->expectExceptionMessage($message);
        $this->pricing->validateCoupon('BAD', $course);
    }

    public static function badCoupons(): array
    {
        return [
            'inactive' => [fn () => ['is_active' => false], 'not valid'],
            'expired' => [fn () => ['expires_at' => now()->subDay()], 'expired'],
            'not started' => [fn () => ['starts_at' => now()->addDay()], 'not active yet'],
            'other course' => [fn () => ['course_id' => Course::factory()->create()->id], 'does not apply'],
            'used up' => [fn () => ['usage_limit' => 2, 'used_count' => 2], 'usage limit'],
            'below minimum' => [fn () => ['min_amount' => 9000], 'minimum'],
        ];
    }

    public function test_unknown_code_is_rejected(): void
    {
        $this->expectException(CouponException::class);
        $this->pricing->validateCoupon('NOPE', Course::factory()->create());
    }

    public function test_per_user_limit_counts_only_orders_where_the_coupon_was_consumed(): void
    {
        $course = Course::factory()->create();
        $user = User::factory()->create();
        $coupon = Coupon::factory()->create(['code' => 'ONCE', 'per_user_limit' => 1]);

        // A pending order does not use up the coupon...
        Order::forceCreate(['user_id' => $user->id, 'course_id' => $course->id, 'coupon_id' => $coupon->id,
            'subtotal' => 5000, 'total' => 4500]);
        $this->assertSame($coupon->id, $this->pricing->validateCoupon('ONCE', $course, $user)->id);

        // ...a fulfilled one does.
        Order::query()->update(['coupon_counted_at' => now()]);
        $this->expectException(CouponException::class);
        $this->pricing->validateCoupon('ONCE', $course, $user);
    }
}
