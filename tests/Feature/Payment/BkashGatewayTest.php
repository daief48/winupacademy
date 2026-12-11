<?php

namespace Tests\Feature\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Models\Coupon;
use App\Models\Enrollment;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Payment\Concerns\PaymentHelpers;
use Tests\TestCase;

class BkashGatewayTest extends TestCase
{
    use PaymentHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBuyer();
        $this->configureBkash();
        Cache::flush();
    }

    private function fakeCreate(): void
    {
        Http::fake([
            'bkash.test/v1/tokenized/checkout/token/grant' => Http::response(['statusCode' => '0000', 'id_token' => 'SECRET-TOKEN', 'expires_in' => 3600]),
            'bkash.test/v1/tokenized/checkout/create' => Http::response([
                'statusCode' => '0000', 'paymentID' => 'PAY123', 'bkashURL' => 'https://pay.bkash.test/PAY123',
            ]),
        ]);
    }

    private function start(?Coupon $coupon = null): Payment
    {
        $this->fakeCreate();
        $this->actingAs($this->buyer);
        if ($coupon) {
            $this->post(route('checkout.coupon', $this->course), ['code' => $coupon->code]);
        }
        $this->post(route('checkout.store', $this->course), ['gateway' => 'bkash'])
            ->assertRedirect('https://pay.bkash.test/PAY123');

        return Payment::where('gateway_payment_id', 'PAY123')->firstOrFail();
    }

    private function completed(array $over = []): array
    {
        $p = Payment::where('gateway_payment_id', 'PAY123')->first();

        return $over + [
            'statusCode' => '0000', 'transactionStatus' => 'Completed', 'paymentID' => 'PAY123', 'trxID' => 'TRX9ABC',
            'amount' => '2500', 'currency' => 'BDT', 'merchantInvoiceNumber' => $p->payload['reference'],
        ];
    }

    public function test_offered_only_when_configured(): void
    {
        config(['payment.bkash.app_secret' => '']);
        $this->actingAs($this->buyer)->get(route('checkout.show', $this->course))->assertDontSee('bKash');
    }

    public function test_initiate_sends_server_computed_amount_and_stores_ids_not_secrets(): void
    {
        $payment = $this->start();

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/tokenized/checkout/create')
            && $r['amount'] === '2500.00' && $r['currency'] === 'BDT' && $r['intent'] === 'sale'
            && $r['callbackURL'] === route('payment.bkash.callback')
            && $r->header('Authorization')[0] === 'SECRET-TOKEN' && $r->header('X-APP-Key')[0] === 'k');
        $this->assertSame('PAY123', $payment->gateway_payment_id);
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertStringNotContainsString('SECRET-TOKEN', json_encode($payment->payload));
        $this->assertFalse($this->premium());
    }

    public function test_success_callback_executes_server_side_and_grants(): void
    {
        $coupon = Coupon::factory()->create(['type' => 'fixed', 'value' => 0.01]);
        $payment = $this->start();
        Http::fake(['bkash.test/v1/tokenized/checkout/execute' => Http::response($this->completed())]);

        // The URL claims "success" but nothing is granted until execute says Completed.
        $this->get(route('payment.bkash.callback', ['paymentID' => 'PAY123', 'status' => 'success']))
            ->assertRedirect(route('orders.show', $payment->order));

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/execute') && $r['paymentID'] === 'PAY123');
        $this->assertTrue($this->premium());
        $this->assertSame(PaymentStatus::Success, $payment->fresh()->status);
        $this->assertSame('TRX9ABC', $payment->fresh()->transaction_id);
        $this->assertSame(OrderStatus::Paid, $payment->order->fresh()->status);

        // Replay: no second execute, nothing changes.
        Http::fake(); // would throw if anything unexpected is called? fake() returns empty 200
        $this->get(route('payment.bkash.callback', ['paymentID' => 'PAY123', 'status' => 'success']));
        Http::assertNothingSent();
        $this->assertSame(1, Enrollment::count());
        $this->assertSame(0, $coupon->fresh()->used_count);
    }

    public function test_forged_success_status_without_completed_payment_grants_nothing(): void
    {
        $payment = $this->start();
        Http::fake([
            'bkash.test/v1/tokenized/checkout/execute' => Http::response(['statusCode' => '2023', 'statusMessage' => 'Insufficient Balance']),
            'bkash.test/v1/tokenized/checkout/payment/status' => Http::response(['statusCode' => '0000', 'transactionStatus' => 'Initiated', 'paymentID' => 'PAY123']),
        ]);

        $this->get(route('payment.bkash.callback', ['paymentID' => 'PAY123', 'status' => 'success']));

        $this->assertFalse($this->premium());
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Pending, $payment->order->fresh()->status);
    }

    public function test_failure_and_cancel_callbacks(): void
    {
        $payment = $this->start();
        Http::fake(['bkash.test/v1/tokenized/checkout/payment/status' => Http::response(['statusCode' => '2062', 'statusMessage' => 'Cancelled'])]);

        $this->get(route('payment.bkash.callback', ['paymentID' => 'PAY123', 'status' => 'cancel']));
        $this->assertSame(PaymentStatus::Cancelled, $payment->fresh()->status);

        $this->get(route('payment.bkash.callback', ['paymentID' => 'PAY123', 'status' => 'failure']));
        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertFalse($this->premium());
    }

    public function test_tampered_amount_goes_to_review(): void
    {
        $payment = $this->start();
        Http::fake(['bkash.test/v1/tokenized/checkout/execute' => Http::response($this->completed(['amount' => '100']))]);

        $this->get(route('payment.bkash.callback', ['paymentID' => 'PAY123', 'status' => 'success']));

        $this->assertFalse($this->premium());
        $this->assertSame(PaymentStatus::Review, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Review, $payment->order->fresh()->status);
    }

    public function test_invoice_mismatch_is_ignored(): void
    {
        $payment = $this->start();
        Http::fake(['bkash.test/v1/tokenized/checkout/execute' => Http::response($this->completed(['merchantInvoiceNumber' => 'SOMEONE-ELSE']))]);

        $this->get(route('payment.bkash.callback', ['paymentID' => 'PAY123', 'status' => 'success']));

        $this->assertFalse($this->premium());
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_unknown_payment_id_is_404_and_gateway_outage_keeps_payment_open(): void
    {
        $this->get(route('payment.bkash.callback', ['paymentID' => 'NOPE', 'status' => 'success']))->assertNotFound();
        $this->get(route('payment.bkash.callback'))->assertNotFound();

        $payment = $this->start();
        Http::fake(['*' => Http::response('boom', 500)]);
        $this->get(route('payment.bkash.callback', ['paymentID' => 'PAY123', 'status' => 'success']))->assertRedirect();
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertFalse($this->premium());
    }

    public function test_duplicate_gateway_transaction_id_goes_to_review(): void
    {
        // Another payment row already holds this bKash trxID.
        $other = $this->order();
        $this->payment($other, PaymentGateway::Bkash, ['transaction_id' => 'TRX9ABC', 'gateway_payment_id' => 'OLD']);

        $payment = $this->start();
        Http::fake(['bkash.test/v1/tokenized/checkout/execute' => Http::response($this->completed())]);
        $this->get(route('payment.bkash.callback', ['paymentID' => 'PAY123', 'status' => 'success']));

        $this->assertFalse($this->premium());
        $this->assertSame(PaymentStatus::Review, $payment->fresh()->status);
    }

    /** @return array<string,array{0:string}> */
    public static function missingFieldProvider(): array
    {
        return [['amount'], ['currency'], ['merchantInvoiceNumber'], ['paymentID']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('missingFieldProvider')]
    public function test_success_response_missing_a_required_field_goes_to_review_not_paid(string $field): void
    {
        $payment = $this->start();
        $body = $this->completed();
        unset($body[$field]);
        Http::fake(['bkash.test/v1/tokenized/checkout/execute' => Http::response($body)]);

        $this->get(route('payment.bkash.callback', ['paymentID' => 'PAY123', 'status' => 'success']));

        $this->assertFalse($this->premium());
        $this->assertSame(PaymentStatus::Review, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Review, $payment->order->fresh()->status);
        $this->assertStringContainsString($field, (string) $payment->fresh()->failure_reason);
    }
}
