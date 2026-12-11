<?php

namespace Tests\Feature\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Coupon;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\Payment\OrderPaid;
use App\Services\Payments\PaymentProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Payment\Concerns\PaymentHelpers;
use Tests\TestCase;

class SandboxFlowTest extends TestCase
{
    use PaymentHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBuyer();
    }

    private function startSandbox(?Coupon $coupon = null): Payment
    {
        $this->actingAs($this->buyer);
        if ($coupon) {
            $this->post(route('checkout.coupon', $this->course), ['code' => $coupon->code])->assertSessionHasNoErrors();
        }
        $this->post(route('checkout.store', $this->course), ['gateway' => 'sandbox'])
            ->assertRedirect();

        return Payment::latest('id')->firstOrFail();
    }

    public function test_full_purchase_flow_success_grants_premium_only_after_verification(): void
    {
        Notification::fake();
        $coupon = Coupon::factory()->create(['value' => 10]);

        $payment = $this->startSandbox($coupon);

        // Hand-off done, nothing granted yet.
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame('2250.00', $payment->amount);
        $this->assertFalse($this->premium());
        $this->assertSame(0, $coupon->fresh()->used_count);

        $this->get(route('payment.sandbox.show', $payment))->assertOk()->assertSee('Simulate success');
        $order = $payment->order;
        $this->post(route('payment.sandbox.complete', $payment), ['outcome' => 'success'])
            ->assertRedirect(route('orders.show', $order));

        $this->assertTrue($this->premium());
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Success, $payment->fresh()->status);
        $this->assertSame(1, $coupon->fresh()->used_count);
        Notification::assertSentTo($this->buyer, OrderPaid::class);

        // Replaying the same completion changes nothing.
        $this->post(route('payment.sandbox.complete', $payment), ['outcome' => 'success']);
        app(PaymentProcessor::class)->process($payment);
        app(PaymentProcessor::class)->process($payment);
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(1, Enrollment::count());
        Notification::assertSentToTimes($this->buyer, OrderPaid::class, 1);

        $this->get(route('orders.receipt', $order))->assertOk()->assertSee($order->order_number)->assertSee('2,250');
    }

    public function test_failure_and_cancel_do_not_grant_access(): void
    {
        $payment = $this->startSandbox();
        $this->post(route('payment.sandbox.complete', $payment), ['outcome' => 'fail']);
        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertFalse($this->premium());

        $order = $payment->order->fresh();
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->get(route('orders.show', $order))->assertOk()->assertSee('not completed');

        // Retry on the same order, then cancel.
        $this->post(route('orders.pay', $order), ['gateway' => 'sandbox'])->assertRedirect();
        $second = Payment::latest('id')->first();
        $this->assertNotSame($payment->id, $second->id);
        $this->post(route('payment.sandbox.complete', $second), ['outcome' => 'cancel']);
        $this->assertSame(PaymentStatus::Cancelled, $second->fresh()->status);
        $this->assertFalse($this->premium());
        $this->assertSame(1, Order::count());
    }

    public function test_tampered_amount_goes_to_review_not_paid(): void
    {
        $payment = $this->startSandbox();
        $payment->forceFill(['payload' => ['sandbox' => ['outcome' => 'success', 'amount' => '10.00']]])->save();

        $outcome = app(PaymentProcessor::class)->process($payment);

        $this->assertSame('review', $outcome->value);
        $this->assertSame(OrderStatus::Review, $payment->order->fresh()->status);
        $this->assertSame(PaymentStatus::Review, $payment->fresh()->status);
        $this->assertFalse($this->premium());
    }

    public function test_wrong_user_cannot_use_another_buyers_order_or_sandbox_payment(): void
    {
        $payment = $this->startSandbox();
        $order = $payment->order;
        $other = User::factory()->create();
        $this->actingAs($other);

        $this->get(route('payment.sandbox.show', $payment))->assertNotFound();
        $this->post(route('payment.sandbox.complete', $payment), ['outcome' => 'success'])->assertNotFound();
        $this->get(route('orders.show', $order))->assertNotFound();
        $this->get(route('orders.receipt', $order))->assertNotFound();
        $this->post(route('orders.pay', $order), ['gateway' => 'sandbox'])->assertNotFound();
        $this->post(route('orders.cancel', $order))->assertNotFound();
        $this->assertFalse($this->premium($other));
    }

    public function test_sandbox_is_unavailable_outside_local_and_testing(): void
    {
        $payment = $this->startSandbox();

        $this->app['env'] = 'production';
        // CSRF is only bypassed in the testing env, so send a real token like a browser would.
        $this->withSession(['_token' => 'tok']);

        $this->actingAs($this->buyer)->get(route('payment.sandbox.show', $payment))->assertNotFound();
        $this->post(route('payment.sandbox.complete', $payment), ['outcome' => 'success', '_token' => 'tok'])->assertNotFound();
        $this->assertFalse($this->premium());

        // And it is not offered, nor can it be started.
        $this->get(route('checkout.show', $this->course))->assertOk()->assertDontSee('Sandbox (test)');
        $this->post(route('checkout.store', $this->course), ['gateway' => 'sandbox', '_token' => 'tok'])
            ->assertRedirect(route('orders.show', $payment->order));
        $this->assertSame(1, Payment::count());

        // Even a stray payment row cannot be settled by the processor.
        $payment->forceFill(['payload' => ['sandbox' => ['outcome' => 'success']]])->save();
        app(PaymentProcessor::class)->process($payment);
        $this->assertFalse($this->premium());
    }

    public function test_receipt_requires_a_paid_order(): void
    {
        $payment = $this->startSandbox();
        $this->get(route('orders.receipt', $payment->order))->assertRedirect(route('orders.show', $payment->order));
    }
}
