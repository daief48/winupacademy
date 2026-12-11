<?php

namespace Tests\Feature\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Coupon;
use App\Models\Enrollment;
use App\Models\Payment;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Payment\Concerns\PaymentHelpers;
use Tests\TestCase;

class SslcommerzGatewayTest extends TestCase
{
    use PaymentHelpers, RefreshDatabase;

    private string $tran;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBuyer();
        $this->configureSsl();
    }

    private function start(?Coupon $coupon = null): Payment
    {
        Http::fake(['sandbox.sslcommerz.com/gwprocess/v4/api.php' => Http::response([
            'status' => 'SUCCESS', 'sessionkey' => 'SESS1', 'GatewayPageURL' => 'https://sandbox.sslcommerz.com/pay/SESS1',
        ])]);
        $this->actingAs($this->buyer);
        if ($coupon) {
            $this->post(route('checkout.coupon', $this->course), ['code' => $coupon->code]);
        }
        $this->post(route('checkout.store', $this->course), ['gateway' => 'sslcommerz'])
            ->assertRedirect('https://sandbox.sslcommerz.com/pay/SESS1');
        auth()->logout(); // callbacks arrive without a session

        $payment = Payment::firstOrFail();
        $this->tran = $payment->transaction_id;

        return $payment;
    }

    private function validation(array $over = []): void
    {
        Http::fake(['sandbox.sslcommerz.com/validator/api/validationserverAPI.php*' => Http::response($over + [
            'status' => 'VALID', 'tran_id' => $this->tran, 'val_id' => 'VAL1', 'amount' => '2500.00',
            'currency_type' => 'BDT', 'currency_amount' => '2500.00', 'risk_level' => '0', 'bank_tran_id' => 'BANK1',
            'store_passwd' => 'pw',
        ])]);
    }

    public function test_initiate_posts_server_amount_and_callback_urls(): void
    {
        $this->start();
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/gwprocess/v4/api.php')
            && $r['total_amount'] === '2500.00' && $r['currency'] === 'BDT' && $r['store_id'] === 'store1'
            && $r['success_url'] === route('payment.sslcommerz.success') && $r['ipn_url'] === route('payment.sslcommerz.ipn'));
        $this->assertFalse($this->premium());
        $this->assertSame(PaymentStatus::Pending, Payment::first()->status);
    }

    public function test_callback_routes_have_no_session_or_csrf(): void
    {
        $route = app('router')->getRoutes()->getByName('payment.sslcommerz.success');
        $excluded = app('router')->gatherRouteMiddleware($route);
        $this->assertNotContains(StartSession::class, $excluded);
        $this->assertNotContains(ValidateCsrfToken::class, $excluded);
    }

    public function test_success_is_validated_with_val_id_then_grants_once(): void
    {
        $coupon = Coupon::factory()->create(['type' => 'fixed', 'value' => 0.01]);
        $payment = $this->start();
        $this->validation();

        $this->post(route('payment.sslcommerz.success'), ['tran_id' => $this->tran, 'val_id' => 'VAL1', 'status' => 'VALID', 'amount' => '1.00'])
            ->assertRedirect(route('orders.show', $payment->order));

        Http::assertSent(fn ($r) => str_contains($r->url(), 'validationserverAPI.php') && $r['val_id'] === 'VAL1' && $r['store_id'] === 'store1');
        $this->assertTrue($this->premium());
        $this->assertSame(OrderStatus::Paid, $payment->order->fresh()->status);
        $this->assertStringNotContainsString('pw', json_encode($payment->fresh()->payload)); // store_passwd redacted

        // IPN + success replay: still one enrollment.
        $this->post(route('payment.sslcommerz.ipn'), ['tran_id' => $this->tran, 'val_id' => 'VAL1'])->assertOk();
        $this->post(route('payment.sslcommerz.success'), ['tran_id' => $this->tran, 'val_id' => 'VAL1']);
        $this->assertSame(1, Enrollment::count());
        $this->assertSame(0, $coupon->fresh()->used_count);
    }

    public function test_coupon_counted_once_across_success_and_ipn(): void
    {
        $coupon = Coupon::factory()->create(['value' => 10]);
        $payment = $this->start($coupon);
        $this->tran = $payment->transaction_id;
        $this->validation(['amount' => '2250.00', 'currency_amount' => '2250.00']);

        $this->post(route('payment.sslcommerz.ipn'), ['tran_id' => $this->tran, 'val_id' => 'VAL1'])->assertOk();
        $this->post(route('payment.sslcommerz.success'), ['tran_id' => $this->tran, 'val_id' => 'VAL1']);
        $this->post(route('payment.sslcommerz.ipn'), ['tran_id' => $this->tran, 'val_id' => 'VAL1']);

        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertTrue($this->premium());
    }

    public function test_tampered_amount_goes_to_review(): void
    {
        $payment = $this->start();
        $this->validation(['amount' => '25.00', 'currency_amount' => '25.00']);

        $this->post(route('payment.sslcommerz.success'), ['tran_id' => $this->tran, 'val_id' => 'VAL1', 'amount' => '2500.00']);

        $this->assertFalse($this->premium());
        $this->assertSame(PaymentStatus::Review, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Review, $payment->order->fresh()->status);
    }

    public function test_wrong_currency_goes_to_review(): void
    {
        $payment = $this->start();
        $this->validation(['currency_type' => 'USD', 'currency_amount' => '2500.00']);
        $this->post(route('payment.sslcommerz.success'), ['tran_id' => $this->tran, 'val_id' => 'VAL1']);
        $this->assertFalse($this->premium());
        $this->assertSame(PaymentStatus::Review, $payment->fresh()->status);
    }

    public function test_val_id_for_a_different_transaction_changes_nothing(): void
    {
        $payment = $this->start();
        $this->validation(['tran_id' => 'SOMEONE-ELSES-TRAN']);

        $this->post(route('payment.sslcommerz.success'), ['tran_id' => $this->tran, 'val_id' => 'VAL1']);

        $this->assertFalse($this->premium());
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_invalid_validation_status_does_not_grant(): void
    {
        $payment = $this->start();
        $this->validation(['status' => 'INVALID_TRANSACTION']);
        $this->post(route('payment.sslcommerz.success'), ['tran_id' => $this->tran, 'val_id' => 'VAL1', 'status' => 'VALID']);
        $this->assertFalse($this->premium());
        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
    }

    public function test_risky_transaction_is_held_for_review(): void
    {
        $payment = $this->start();
        $this->validation(['risk_level' => '1']);
        $this->post(route('payment.sslcommerz.success'), ['tran_id' => $this->tran, 'val_id' => 'VAL1']);
        $this->assertFalse($this->premium());
        $this->assertSame(PaymentStatus::Review, $payment->fresh()->status);
    }

    public function test_fail_and_cancel_callbacks(): void
    {
        $payment = $this->start();
        Http::fake(['sandbox.sslcommerz.com/validator/api/merchantTransIDvalidationAPI.php*' => Http::response(['APIConnect' => 'DONE', 'no_of_trans_found' => 0, 'element' => []])]);

        $this->post(route('payment.sslcommerz.cancel'), ['tran_id' => $this->tran])->assertRedirect(route('orders.show', $payment->order));
        $this->assertSame(PaymentStatus::Cancelled, $payment->fresh()->status);

        $this->post(route('payment.sslcommerz.fail'), ['tran_id' => $this->tran]);
        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertFalse($this->premium());
    }

    public function test_forged_cancel_cannot_block_a_real_payment(): void
    {
        $payment = $this->start();
        Http::fake(['sandbox.sslcommerz.com/validator/api/merchantTransIDvalidationAPI.php*' => Http::response(['element' => []])]);
        $this->post(route('payment.sslcommerz.cancel'), ['tran_id' => $this->tran]);

        $this->validation();
        $this->post(route('payment.sslcommerz.ipn'), ['tran_id' => $this->tran, 'val_id' => 'VAL1']);

        $this->assertTrue($this->premium());
    }

    public function test_fail_callback_that_was_actually_paid_is_still_settled(): void
    {
        $payment = $this->start();
        Http::fake([
            'sandbox.sslcommerz.com/validator/api/merchantTransIDvalidationAPI.php*' => Http::response(['element' => [['status' => 'VALID', 'val_id' => 'VAL1']]]),
            'sandbox.sslcommerz.com/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALIDATED', 'tran_id' => $this->tran, 'amount' => '2500.00', 'currency_type' => 'BDT', 'risk_level' => '0',
            ]),
        ]);
        $this->post(route('payment.sslcommerz.fail'), ['tran_id' => $this->tran]);
        $this->assertTrue($this->premium());
    }

    public function test_unknown_tran_id_is_404(): void
    {
        $this->post(route('payment.sslcommerz.success'), ['tran_id' => 'nope', 'val_id' => 'x'])->assertNotFound();
        $this->post(route('payment.sslcommerz.ipn'), [])->assertNotFound();
    }
}
