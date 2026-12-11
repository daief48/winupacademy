<?php

namespace App\Services\Payments\Gateways;

use App\Enums\PaymentGateway as Gateway;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\GatewayException;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\VerificationResult;
use App\Support\Money;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Nagad Payment Gateway (initialize -> complete -> callback -> verify). Sensitive data is RSA-encrypted with
 * Nagad's public key (PKCS#1 v1.5) and signed SHA256withRSA with the merchant private key.
 * NOT yet exercised against the live sandbox (no credentials supplied); see docs/PAYMENTS.md.
 */
class NagadGateway implements PaymentGateway
{
    public function key(): Gateway
    {
        return Gateway::Nagad;
    }

    public function isAvailable(): bool
    {
        return filled(config('payment.nagad.base_url')) && filled(config('payment.nagad.merchant_id'))
            && filled(config('payment.nagad.merchant_number'))
            && $this->loadKey('public_key', false) !== null && $this->loadKey('private_key', true) !== null
            && extension_loaded('openssl');
    }

    public function initiate(Order $order, Payment $payment): string
    {
        $this->ensureAvailable();
        $merchantId = (string) config('payment.nagad.merchant_id');
        $reference = 'WU'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT).Str::upper(Str::random(6));
        $challenge = Str::random(40);
        $now = now('Asia/Dhaka')->format('YmdHis');

        $sensitive = ['merchantId' => $merchantId, 'datetime' => $now, 'orderId' => $reference, 'challenge' => $challenge];
        $init = $this->post("/api/dfs/check-out/initialize/{$merchantId}/{$reference}", [
            'accountNumber' => (string) config('payment.nagad.merchant_number'),
            'dateTime' => $now,
            'sensitiveData' => $this->encrypt($sensitive),
            'signature' => $this->sign($sensitive),
        ]);

        if (empty($init['sensitiveData'])) {
            throw new GatewayException('Nagad did not initialise the payment: '.($init['message'] ?? 'unknown error'));
        }
        $plain = $this->decrypt((string) $init['sensitiveData']);
        if (empty($plain['paymentReferenceId']) || empty($plain['challenge'])) {
            throw new GatewayException('Nagad returned an incomplete initialisation.');
        }

        $sensitiveComplete = [
            'merchantId' => $merchantId,
            'orderId' => $reference,
            'currencyCode' => '050',
            'amount' => $this->amount($order->total),
            'challenge' => $plain['challenge'],
        ];
        $complete = $this->post('/api/dfs/check-out/complete/'.$plain['paymentReferenceId'], [
            'sensitiveData' => $this->encrypt($sensitiveComplete),
            'signature' => $this->sign($sensitiveComplete),
            'merchantCallbackURL' => route('payment.nagad.callback'),
            'additionalMerchantInfo' => ['order_number' => $order->order_number],
        ]);

        if (($complete['status'] ?? null) !== 'Success' || empty($complete['callBackUrl'])) {
            throw new GatewayException('Nagad did not complete the session: '.($complete['message'] ?? 'unknown error'));
        }

        $payment->forceFill([
            'gateway_payment_id' => $plain['paymentReferenceId'],
            'payload' => ['reference' => $reference],
        ])->save();

        return $complete['callBackUrl'];
    }

    /** $input: ['payment_ref_id' => ...] from the callback; only used to know what to look up. */
    public function verify(Payment $payment, array $input): VerificationResult
    {
        $this->ensureAvailable();
        $ref = $payment->gateway_payment_id;
        if (! $ref) {
            return new VerificationResult(VerificationResult::INVALID);
        }

        $res = $this->get('/api/dfs/verify/payment/'.rawurlencode($ref));

        $orderId = ($payment->payload ?? [])['reference'] ?? null;
        if (isset($res['paymentRefId']) && $res['paymentRefId'] !== $ref) {
            return new VerificationResult(VerificationResult::INVALID, payload: $res);
        }
        if (isset($res['orderId']) && $orderId && $res['orderId'] !== $orderId) {
            return new VerificationResult(VerificationResult::INVALID, payload: $res);
        }
        if (isset($res['merchantId']) && $res['merchantId'] !== (string) config('payment.nagad.merchant_id')) {
            return new VerificationResult(VerificationResult::INVALID, payload: $res);
        }

        $status = strtolower((string) ($res['status'] ?? ''));

        if ($status === 'success') {
            // Fail closed: require the amount and proof the response is for THIS payment.
            $missing = [];
            if (! isset($res['amount']) || ! is_numeric($res['amount'])) {
                $missing[] = 'amount';
            }
            if (empty($res['orderId']) || ! $orderId) {
                $missing[] = 'orderId';
            }
            if (empty($res['paymentRefId'])) {
                $missing[] = 'paymentRefId';
            }
            if ($missing) {
                return new VerificationResult(
                    VerificationResult::REVIEW,
                    amount: isset($res['amount']) && is_numeric($res['amount']) ? Money::fromPaisa(Money::toPaisa($res['amount'])) : null,
                    payload: $res,
                    reason: 'Nagad reported success but the response lacked: '.implode(', ', $missing).'.',
                );
            }

            return new VerificationResult(
                VerificationResult::PAID,
                amount: isset($res['amount']) ? Money::fromPaisa(Money::toPaisa($res['amount'])) : null,
                currency: 'BDT',
                gatewayPaymentId: $ref,
                transactionId: $res['issuerPaymentRefNo'] ?? null,
                payload: $res,
            );
        }
        if (in_array($status, ['cancelled', 'aborted', 'usercancel'], true)) {
            return new VerificationResult(VerificationResult::CANCELLED, payload: $res);
        }
        if (in_array($status, ['pending', 'ready', 'inprogress', 'initiated', ''], true)) {
            return new VerificationResult(VerificationResult::PENDING, payload: $res);
        }

        return new VerificationResult(VerificationResult::FAILED, payload: $res, reason: 'Nagad status: '.($res['status'] ?? 'unknown'));
    }

    // ---------------------------------------------------------------------------------------------

    private function ensureAvailable(): void
    {
        if (! $this->isAvailable()) {
            throw new GatewayException('Nagad is not configured.');
        }
    }

    private function amount(string $total): string
    {
        $paisa = Money::toPaisa($total);

        return $paisa % 100 === 0 ? (string) intdiv($paisa, 100) : Money::fromPaisa($paisa);
    }

    private function headers(): array
    {
        return [
            'X-KM-Api-Version' => 'v-0.2.0',
            'X-KM-IP-V4' => request()?->ip() ?? '127.0.0.1',
            'X-KM-Client-Type' => 'PC_WEB',
            'Content-Type' => 'application/json',
        ];
    }

    private function url(string $path): string
    {
        return rtrim((string) config('payment.nagad.base_url'), '/').$path;
    }

    /** @return array<string,mixed> */
    private function post(string $path, array $body): array
    {
        try {
            $json = Http::timeout((int) config('payment.http.timeout', 20))->withHeaders($this->headers())->acceptJson()->asJson()
                ->post($this->url($path), $body)->json();
        } catch (Throwable) {
            throw new GatewayException('Could not reach Nagad.');
        }

        return is_array($json) ? $json : throw new GatewayException('Nagad returned an unreadable response.');
    }

    /** @return array<string,mixed> */
    private function get(string $path): array
    {
        try {
            $json = Http::timeout((int) config('payment.http.timeout', 20))->withHeaders($this->headers())->acceptJson()
                ->get($this->url($path))->json();
        } catch (Throwable) {
            throw new GatewayException('Could not reach Nagad.');
        }

        return is_array($json) ? $json : throw new GatewayException('Nagad returned an unreadable response.');
    }

    private function encrypt(array $data): string
    {
        $key = openssl_pkey_get_public($this->loadKey('public_key', false) ?? '');
        if (! $key || ! openssl_public_encrypt(json_encode($data), $out, $key, OPENSSL_PKCS1_PADDING)) {
            throw new GatewayException('Could not encrypt the Nagad request (check NAGAD_PUBLIC_KEY).');
        }

        return base64_encode($out);
    }

    private function sign(array $data): string
    {
        $key = openssl_pkey_get_private($this->loadKey('private_key', true) ?? '');
        if (! $key || ! openssl_sign(json_encode($data), $sig, $key, OPENSSL_ALGO_SHA256)) {
            throw new GatewayException('Could not sign the Nagad request (check NAGAD_PRIVATE_KEY).');
        }

        return base64_encode($sig);
    }

    /** @return array<string,mixed> */
    private function decrypt(string $b64): array
    {
        $key = openssl_pkey_get_private($this->loadKey('private_key', true) ?? '');
        if (! $key || ! openssl_private_decrypt((string) base64_decode($b64, true), $out, $key, OPENSSL_PKCS1_PADDING)) {
            throw new GatewayException('Could not decrypt the Nagad response (check NAGAD_PRIVATE_KEY).');
        }
        $data = json_decode($out, true);

        return is_array($data) ? $data : throw new GatewayException('Nagad returned an unreadable payload.');
    }

    /** Accepts a file path (absolute or under storage/app/private), a PEM, or bare base64 key text. Returns PEM. */
    private function loadKey(string $name, bool $private): ?string
    {
        $raw = trim((string) config('payment.nagad.'.$name));
        if ($raw === '') {
            return null;
        }

        if (! str_contains($raw, '-----BEGIN') && strlen($raw) < 300) {
            foreach ([$raw, storage_path('app/private/'.ltrim($raw, '/\\')), base_path($raw)] as $path) {
                if (is_file($path)) {
                    $raw = trim((string) file_get_contents($path));
                    break;
                }
            }
        }

        $raw = str_replace('\n', "\n", $raw);
        if (str_contains($raw, '-----BEGIN')) {
            return $raw;
        }
        if (! preg_match('/^[A-Za-z0-9+\/=\s]+$/', $raw)) {
            return null;
        }

        $label = $private ? 'PRIVATE KEY' : 'PUBLIC KEY';

        return "-----BEGIN {$label}-----\n".chunk_split(preg_replace('/\s+/', '', $raw), 64, "\n")."-----END {$label}-----\n";
    }
}
