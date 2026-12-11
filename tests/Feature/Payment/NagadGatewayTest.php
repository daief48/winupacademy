<?php

namespace Tests\Feature\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Enrollment;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Payment\Concerns\PaymentHelpers;
use Tests\TestCase;

class NagadGatewayTest extends TestCase
{
    use PaymentHelpers, RefreshDatabase;

    /** @var array{pub:string,priv:string} */
    private array $merchant;

    /** @var array{pub:string,priv:string} */
    private array $nagad;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBuyer();

        $this->merchant = $this->keypair();
        $this->nagad = $this->keypair();

        config(['payment.nagad' => [
            'base_url' => 'https://nagad.test', 'merchant_id' => 'MID1', 'merchant_number' => '01700000001',
            'public_key' => $this->nagad['pub'], 'private_key' => $this->merchant['priv'],
        ]]);
    }

    /** @return array{pub:string,priv:string} */
    private function keypair(): array
    {
        $opts = ['private_key_bits' => 2048];
        $cnf = dirname(PHP_BINARY).'/extras/openssl/openssl.cnf';
        if (is_file($cnf)) {
            $opts['config'] = $cnf;
        }
        $res = openssl_pkey_new($opts);
        if (! $res) {
            $this->markTestSkipped('OpenSSL cannot generate keys here.');
        }
        openssl_pkey_export($res, $priv, null, is_file($cnf) ? ['config' => $cnf] : []);

        return ['priv' => $priv, 'pub' => openssl_pkey_get_details($res)['key']];
    }

    private function start(): Payment
    {
        $merchantPub = $this->merchant['pub'];
        Http::fake([
            'nagad.test/api/dfs/check-out/initialize/*' => function ($request) use ($merchantPub) {
                // Prove the request is really encrypted for Nagad and signed by the merchant.
                $plain = null;
                openssl_private_decrypt(base64_decode($request['sensitiveData']), $plain, openssl_pkey_get_private($this->nagad['priv']), OPENSSL_PKCS1_PADDING);
                $data = json_decode($plain, true);
                $ok = ($data['merchantId'] ?? null) === 'MID1'
                    && openssl_verify($plain, base64_decode($request['signature']), openssl_pkey_get_public($this->merchant['pub']), OPENSSL_ALGO_SHA256) === 1;
                if (! $ok) {
                    return Http::response(['message' => 'bad signature'], 400);
                }
                openssl_public_encrypt(json_encode(['paymentReferenceId' => 'NREF1', 'challenge' => 'CHAL1']), $enc, openssl_pkey_get_public($merchantPub), OPENSSL_PKCS1_PADDING);

                return Http::response(['sensitiveData' => base64_encode($enc), 'signature' => 'x']);
            },
            'nagad.test/api/dfs/check-out/complete/NREF1' => Http::response(['status' => 'Success', 'callBackUrl' => 'https://nagad.test/pay/NREF1']),
        ]);

        $this->actingAs($this->buyer)->post(route('checkout.store', $this->course), ['gateway' => 'nagad'])
            ->assertRedirect('https://nagad.test/pay/NREF1');

        return Payment::firstOrFail();
    }

    private function verifyResponse(Payment $p, array $over = []): array
    {
        return $over + [
            'merchantId' => 'MID1', 'orderId' => $p->payload['reference'], 'paymentRefId' => 'NREF1', 'amount' => '2500',
            'issuerPaymentRefNo' => 'ISS99', 'status' => 'Success', 'statusCode' => '000',
        ];
    }

    public function test_hidden_without_credentials(): void
    {
        config(['payment.nagad.private_key' => '']);
        $this->actingAs($this->buyer)->get(route('checkout.show', $this->course))->assertDontSee('>Nagad<', false);
    }

    public function test_initialize_and_complete_use_rsa_encryption_and_signature(): void
    {
        $payment = $this->start();
        $this->assertSame('NREF1', $payment->gateway_payment_id);
        Http::assertSent(function ($r) {
            if (! str_contains($r->url(), '/complete/NREF1')) {
                return false;
            }
            openssl_private_decrypt(base64_decode($r['sensitiveData']), $plain, openssl_pkey_get_private($this->nagad['priv']), OPENSSL_PKCS1_PADDING);
            $d = json_decode($plain, true);

            return $d['amount'] === '2500' && $d['challenge'] === 'CHAL1' && $d['currencyCode'] === '050'
                && $r['merchantCallbackURL'] === route('payment.nagad.callback');
        });
        $this->assertFalse($this->premium());
    }

    public function test_success_callback_verifies_with_nagad_and_grants_once(): void
    {
        $payment = $this->start();
        Http::fake(['nagad.test/api/dfs/verify/payment/NREF1' => Http::response($this->verifyResponse($payment))]);

        $this->get(route('payment.nagad.callback', ['payment_ref_id' => 'NREF1', 'status' => 'Success']))
            ->assertRedirect(route('orders.show', $payment->order));

        $this->assertTrue($this->premium());
        $this->assertSame('ISS99', $payment->fresh()->transaction_id);
        $this->assertSame(OrderStatus::Paid, $payment->order->fresh()->status);

        $this->get(route('payment.nagad.callback', ['payment_ref_id' => 'NREF1', 'status' => 'Success']));
        $this->assertSame(1, Enrollment::count());
    }

    public function test_forged_success_query_string_with_unpaid_status_grants_nothing(): void
    {
        $payment = $this->start();
        Http::fake(['nagad.test/api/dfs/verify/payment/NREF1' => Http::response($this->verifyResponse($payment, ['status' => 'Aborted']))]);

        $this->get(route('payment.nagad.callback', ['payment_ref_id' => 'NREF1', 'status' => 'Success']));

        $this->assertFalse($this->premium());
        $this->assertSame(PaymentStatus::Cancelled, $payment->fresh()->status);
    }

    public function test_failed_status(): void
    {
        $payment = $this->start();
        Http::fake(['nagad.test/api/dfs/verify/payment/NREF1' => Http::response($this->verifyResponse($payment, ['status' => 'Failed']))]);
        $this->get(route('payment.nagad.callback', ['payment_ref_id' => 'NREF1']));
        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
    }

    public function test_tampered_amount_goes_to_review(): void
    {
        $payment = $this->start();
        Http::fake(['nagad.test/api/dfs/verify/payment/NREF1' => Http::response($this->verifyResponse($payment, ['amount' => '10']))]);
        $this->get(route('payment.nagad.callback', ['payment_ref_id' => 'NREF1']));
        $this->assertFalse($this->premium());
        $this->assertSame(PaymentStatus::Review, $payment->fresh()->status);
    }

    public function test_order_id_mismatch_is_ignored(): void
    {
        $payment = $this->start();
        Http::fake(['nagad.test/api/dfs/verify/payment/NREF1' => Http::response($this->verifyResponse($payment, ['orderId' => 'OTHER']))]);
        $this->get(route('payment.nagad.callback', ['payment_ref_id' => 'NREF1']));
        $this->assertFalse($this->premium());
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_unknown_reference_is_404(): void
    {
        $this->get(route('payment.nagad.callback', ['payment_ref_id' => 'ZZZ']))->assertNotFound();
    }

    /** @return array<string,array{0:string}> */
    public static function missingFieldProvider(): array
    {
        return [['amount'], ['orderId'], ['paymentRefId']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('missingFieldProvider')]
    public function test_success_response_missing_a_required_field_goes_to_review_not_paid(string $field): void
    {
        $payment = $this->start();
        $body = $this->verifyResponse($payment);
        unset($body[$field]);
        Http::fake(['nagad.test/api/dfs/verify/payment/NREF1' => Http::response($body)]);

        $this->get(route('payment.nagad.callback', ['payment_ref_id' => 'NREF1', 'status' => 'Success']));

        $this->assertFalse($this->premium());
        $this->assertSame(PaymentStatus::Review, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Review, $payment->order->fresh()->status);
    }
}
