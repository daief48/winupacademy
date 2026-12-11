<?php

namespace Tests\Feature\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\Payment\OrderPaid;
use App\Services\Payments\ManualPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;
use Tests\Feature\Payment\Concerns\PaymentHelpers;
use Tests\TestCase;

class ManualPaymentTest extends TestCase
{
    use PaymentHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBuyer();
        $this->manualNumbers();
    }

    private function submit(string $trx = '8n7a6d5ee7', string $method = 'bkash')
    {
        $order = Order::first() ?? $this->order();

        return $this->actingAs($this->buyer)->post(route('orders.manual.store', [$order, $method]), [
            'sender_number' => '01712345678', 'trx_id' => $trx,
        ]);
    }

    public function test_page_shows_receiving_number_and_hides_when_not_set(): void
    {
        $order = $this->order();
        $this->actingAs($this->buyer)->get(route('orders.manual.show', [$order, 'bkash']))
            ->assertOk()->assertSee('01711111111')->assertDontSee('01822222222');

        Setting::set('payment.manual.bkash_number', '');
        $this->get(route('orders.manual.show', [$order, 'bkash']))->assertNotFound();
        $this->get(route('checkout.show', $this->course))->assertDontSee('bKash (Send Money)');
        $this->get(route('orders.manual.show', [$order, 'rocket']))->assertNotFound();
    }

    public function test_submission_creates_review_payment_and_does_not_grant_premium(): void
    {
        $coupon = Coupon::factory()->create();
        $order = $this->order(['coupon_id' => $coupon->id, 'coupon_code' => $coupon->code]);

        $this->submit()->assertRedirect(route('orders.show', $order))->assertSessionHas('success');

        $payment = Payment::first();
        $this->assertSame(PaymentGateway::ManualBkash, $payment->gateway);
        $this->assertSame(PaymentStatus::Review, $payment->status);
        $this->assertSame('8N7A6D5EE7', $payment->transaction_id);
        $this->assertSame('01712345678', $payment->sender_number);
        $this->assertSame(OrderStatus::Review, $order->fresh()->status);
        $this->assertFalse($this->premium());
        $this->assertSame(0, $coupon->fresh()->used_count);
    }

    public function test_format_validation_and_trxid_reuse(): void
    {
        $order = $this->order();
        $this->submit('BAD!')->assertSessionHasErrors('trx_id');
        $this->submit('SHORT')->assertSessionHasErrors('trx_id');
        $this->actingAs($this->buyer)->post(route('orders.manual.store', [$order, 'bkash']), ['sender_number' => '12345', 'trx_id' => '8N7A6D5EE7'])
            ->assertSessionHasErrors('trx_id');
        $this->assertSame(0, Payment::count());

        $this->submit()->assertSessionHasNoErrors();

        // Same TrxID on another order (even another buyer), on either manual method, is refused.
        $other = User::factory()->create();
        $order2 = $this->order(['user_id' => $other->id]);
        $this->actingAs($other)->post(route('orders.manual.store', [$order2, 'bkash']), ['sender_number' => '01712345678', 'trx_id' => '8N7A6D5EE7'])
            ->assertSessionHasErrors('trx_id');
        $this->actingAs($other)->post(route('orders.manual.store', [$order2, 'nagad']), ['sender_number' => '01712345678', 'trx_id' => '8n7a 6d5ee7'])
            ->assertSessionHasErrors('trx_id');
        $this->assertSame(1, Payment::count());
    }

    public function test_second_submission_on_same_order_is_refused_while_one_is_waiting(): void
    {
        $this->submit('AAAAAAAA11')->assertSessionHasNoErrors();
        $this->submit('BBBBBBBB22')->assertSessionHasErrors('trx_id');
        $this->assertSame(1, Payment::count());
    }

    public function test_admin_approve_grants_premium_once_and_sends_email(): void
    {
        Notification::fake();
        $coupon = Coupon::factory()->create();
        $order = $this->order(['coupon_id' => $coupon->id, 'coupon_code' => $coupon->code]);
        $this->submit();
        $payment = Payment::first();
        $admin = User::factory()->admin()->create();

        $svc = app(ManualPaymentService::class);
        $svc->approve($payment, $admin);
        $svc->approve($payment, $admin);

        $this->assertTrue($this->premium());
        $this->assertSame(PaymentStatus::Success, $payment->fresh()->status);
        $this->assertSame($admin->id, $payment->fresh()->verified_by);
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame(1, $coupon->fresh()->used_count);
        Notification::assertSentToTimes($this->buyer, OrderPaid::class, 1);
    }

    public function test_admin_reject_keeps_trxid_reserved_and_buyer_can_retry_with_new_trxid(): void
    {
        $order = $this->order();
        $this->submit();
        $payment = Payment::first();
        $admin = User::factory()->admin()->create();

        app(ManualPaymentService::class)->reject($payment, $admin, 'Not found');

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Failed, $order->fresh()->status);
        $this->assertFalse($this->premium());

        $this->submit()->assertSessionHasErrors('trx_id');
        $this->submit('CCCCCCCC33')->assertSessionHasNoErrors();
        $this->assertSame(2, Payment::count());
        $this->assertSame(OrderStatus::Review, $order->fresh()->status);
    }

    public function test_service_rejects_non_manual_payment(): void
    {
        $order = $this->order();
        $payment = $this->payment($order, PaymentGateway::Sandbox);
        $this->expectException(InvalidArgumentException::class);
        app(ManualPaymentService::class)->approve($payment, User::factory()->admin()->create());
    }

    public function test_other_users_cannot_submit_for_my_order(): void
    {
        $order = $this->order();
        $this->actingAs(User::factory()->create())->post(route('orders.manual.store', [$order, 'bkash']), [
            'sender_number' => '01712345678', 'trx_id' => 'DDDDDDDD44',
        ])->assertNotFound();
        $this->assertSame(0, Payment::count());
    }
}
