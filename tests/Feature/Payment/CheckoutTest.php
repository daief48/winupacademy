<?php

namespace Tests\Feature\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentGateway;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\EnrollmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Payment\Concerns\PaymentHelpers;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use PaymentHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBuyer();
    }

    public function test_guest_and_unverified_users_cannot_checkout(): void
    {
        $this->get(route('checkout.show', $this->course))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->unverified()->create())
            ->get(route('checkout.show', $this->course))->assertRedirect();
    }

    public function test_checkout_page_shows_price_benefits_and_only_configured_gateways(): void
    {
        $this->actingAs($this->buyer)->get(route('checkout.show', $this->course))
            ->assertOk()->assertSee('Free vs Premium')->assertSee('2,500')
            ->assertSee('Sandbox (test)')
            ->assertDontSee('SSLCommerz')->assertDontSee('Send Money')->assertDontSee('Nagad');

        $this->configureSsl();
        $this->manualNumbers();
        $this->get(route('checkout.show', $this->course))->assertSee('SSLCommerz')->assertSee('bKash (Send Money)');
    }

    public function test_unconfigured_gateway_refuses_to_start(): void
    {
        $this->actingAs($this->buyer)->post(route('checkout.store', $this->course), ['gateway' => 'bkash'])
            ->assertRedirect();
        $this->assertSame(0, Payment::count());
        $this->post(route('checkout.store', $this->course), ['gateway' => 'bogus'])->assertSessionHasErrors('gateway');
    }

    public function test_existing_owner_is_redirected_and_cannot_create_an_order(): void
    {
        app(EnrollmentService::class)->grant($this->buyer, $this->course);

        $this->actingAs($this->buyer)->get(route('checkout.show', $this->course))
            ->assertRedirect(route('dashboard.course', $this->course));
        $this->post(route('checkout.store', $this->course), ['gateway' => 'sandbox'])
            ->assertRedirect(route('dashboard.course', $this->course));
        $this->assertSame(0, Order::count());
    }

    public function test_unpublished_course_is_404(): void
    {
        $course = Course::factory()->unpublished()->create();
        $this->actingAs($this->buyer)->get(route('checkout.show', $course))->assertNotFound();
    }

    public function test_coupon_apply_remove_and_invalid(): void
    {
        $coupon = Coupon::factory()->create(['value' => 20]);
        $this->actingAs($this->buyer);

        $this->post(route('checkout.coupon', $this->course), ['code' => strtolower($coupon->code)])->assertRedirect(route('checkout.show', $this->course));
        $this->get(route('checkout.show', $this->course))->assertSee('2,000')->assertSee($coupon->code);

        $this->post(route('checkout.coupon', $this->course), ['remove' => 1]);
        $this->get(route('checkout.show', $this->course))->assertDontSee('Coupon '.$coupon->code);

        $this->post(route('checkout.coupon', $this->course), ['code' => 'NOPE'])->assertSessionHasErrors('code');
        $expired = Coupon::factory()->expired()->create();
        $this->post(route('checkout.coupon', $this->course), ['code' => $expired->code])->assertSessionHasErrors('code');
    }

    public function test_coupon_endpoint_is_rate_limited(): void
    {
        $this->actingAs($this->buyer);
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('checkout.coupon', $this->course), ['code' => 'NOPE'.$i]);
        }
        $this->post(route('checkout.coupon', $this->course), ['code' => 'NOPE'])->assertStatus(429);
    }

    public function test_order_amounts_are_computed_server_side_and_creation_is_idempotent(): void
    {
        $this->actingAs($this->buyer);

        // Browser-supplied price fields are ignored.
        $this->post(route('checkout.store', $this->course), ['gateway' => 'sandbox', 'total' => '1', 'amount' => '1', 'price' => '1']);
        $this->post(route('checkout.store', $this->course), ['gateway' => 'sandbox', 'total' => '1']);

        $this->assertSame(1, Order::count());
        $order = Order::first();
        $this->assertSame('2500.00', $order->total);
        $this->assertStringStartsWith('WU-', $order->order_number);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame('2500.00', Payment::first()->amount);
    }

    public function test_free_coupon_enrols_directly_and_counts_usage_once(): void
    {
        $coupon = Coupon::factory()->create(['value' => 100]);
        $this->actingAs($this->buyer);
        $this->post(route('checkout.coupon', $this->course), ['code' => $coupon->code]);

        $this->post(route('checkout.store', $this->course))->assertRedirect();
        $this->assertTrue($this->premium());
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(PaymentGateway::Free, Payment::first()->gateway);

        $this->post(route('checkout.store', $this->course));
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(1, Enrollment::count());
    }

    public function test_discounted_course_uses_discount_price(): void
    {
        $course = Course::factory()->discounted(1800)->create(['price' => 5000]);
        $this->actingAs($this->buyer)->post(route('checkout.store', $course), ['gateway' => 'sandbox']);
        $this->assertSame('1800.00', Order::first()->total);
        $this->assertSame('1800.00', Order::first()->subtotal);
    }
}
