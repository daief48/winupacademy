<?php

namespace App\Services\Payments\Gateways;

use App\Enums\PaymentGateway as Gateway;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\GatewayException;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\Redactor;
use App\Services\Payments\VerificationResult;
use App\Support\Money;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * bKash Tokenized Checkout (v1.2.0-beta shapes): grant token -> create -> (buyer pays) -> execute / query.
 * NOT yet exercised against the live sandbox (no credentials supplied); see docs/PAYMENTS.md.
 */
class BkashGateway implements PaymentGateway
{
    public function key(): Gateway
    {
        return Gateway::Bkash;
    }

    public function isAvailable(): bool
    {
        return filled($this->cfg('base_url')) && filled($this->cfg('app_key')) && filled($this->cfg('app_secret'))
            && filled($this->cfg('username')) && filled($this->cfg('password'));
    }

    public function initiate(Order $order, Payment $payment): string
    {
        $this->ensureAvailable();
        $reference = 'WU'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT).Str::upper(Str::random(6));

        $res = $this->post('/tokenized/checkout/create', [
            'mode' => '0011',
            'payerReference' => (string) $order->user_id,
            'callbackURL' => route('payment.bkash.callback'),
            'amount' => $this->amount($order->total),
            'currency' => $order->currency,
            'intent' => 'sale',
            'merchantInvoiceNumber' => $reference,
        ]);

        if (($res['statusCode'] ?? null) !== '0000' || empty($res['paymentID']) || empty($res['bkashURL'])) {
            throw new GatewayException('bKash did not create the payment: '.($res['statusMessage'] ?? 'unknown error'));
        }

        $payment->forceFill([
            'gateway_payment_id' => $res['paymentID'],
            'payload' => ['reference' => $reference, 'create' => Redactor::clean($res)],
        ])->save();

        return $res['bkashURL'];
    }

    public function verify(Payment $payment, array $input): VerificationResult
    {
        $this->ensureAvailable();
        $paymentId = $payment->gateway_payment_id;
        if (! $paymentId) {
            return new VerificationResult(VerificationResult::INVALID);
        }

        $browserStatus = strtolower((string) ($input['status'] ?? ''));
        $res = null;

        // The status in the URL is only a hint about which API to call; the API answer decides.
        if ($browserStatus === 'success') {
            $res = $this->post('/tokenized/checkout/execute', ['paymentID' => $paymentId]);
        }
        if (! $res || ($res['statusCode'] ?? null) !== '0000' || ($res['transactionStatus'] ?? null) !== 'Completed') {
            // Already executed (replay), cancelled, or failed: ask bKash for the real state.
            $res = $this->post('/tokenized/checkout/payment/status', ['paymentID' => $paymentId]) ?? [];
        }

        $status = $res['transactionStatus'] ?? null;
        $ref = ($payment->payload ?? [])['reference'] ?? null;

        if (isset($res['merchantInvoiceNumber']) && $ref && $res['merchantInvoiceNumber'] !== $ref) {
            return new VerificationResult(VerificationResult::INVALID, payload: $res);
        }
        if (isset($res['paymentID']) && $res['paymentID'] !== $paymentId) {
            return new VerificationResult(VerificationResult::INVALID, payload: $res);
        }

        if ($status === 'Completed' && ($res['statusCode'] ?? '0000') === '0000') {
            // Fail closed: money is only confirmed when the response proves WHAT was paid and for WHICH payment.
            $missing = [];
            if (! isset($res['amount']) || ! is_numeric($res['amount'])) {
                $missing[] = 'amount';
            }
            if (empty($res['currency'])) {
                $missing[] = 'currency';
            }
            if (empty($res['merchantInvoiceNumber']) || ! $ref) {
                $missing[] = 'merchantInvoiceNumber';
            }
            if (empty($res['paymentID'])) {
                $missing[] = 'paymentID';
            }
            if ($missing) {
                return new VerificationResult(
                    VerificationResult::REVIEW,
                    amount: isset($res['amount']) && is_numeric($res['amount']) ? Money::fromPaisa(Money::toPaisa($res['amount'])) : null,
                    currency: $res['currency'] ?? null,
                    payload: $res,
                    reason: 'bKash reported success but the response lacked: '.implode(', ', $missing).'.',
                );
            }

            return new VerificationResult(
                VerificationResult::PAID,
                amount: isset($res['amount']) ? Money::fromPaisa(Money::toPaisa($res['amount'])) : null,
                currency: $res['currency'] ?? null,
                gatewayPaymentId: $paymentId,
                transactionId: $res['trxID'] ?? null,
                payload: $res,
            );
        }

        if ($status === 'Initiated' && $browserStatus === 'success') {
            return new VerificationResult(VerificationResult::PENDING, payload: $res);
        }

        return new VerificationResult(
            $browserStatus === 'cancel' ? VerificationResult::CANCELLED : VerificationResult::FAILED,
            payload: $res,
            reason: $res['statusMessage'] ?? null,
        );
    }

    // ---------------------------------------------------------------------------------------------

    private function ensureAvailable(): void
    {
        if (! $this->isAvailable()) {
            throw new GatewayException('bKash is not configured.');
        }
    }

    private function cfg(string $key): mixed
    {
        return config('payment.bkash.'.$key);
    }

    private function amount(string $amount): string
    {
        return Money::fromPaisa(Money::toPaisa($amount));
    }

    private function url(string $path): string
    {
        return rtrim((string) $this->cfg('base_url'), '/').$path;
    }

    private function http(): PendingRequest
    {
        return Http::timeout((int) config('payment.http.timeout', 20))->acceptJson()->asJson();
    }

    private function token(): string
    {
        $cacheKey = 'bkash.id_token.'.md5($this->cfg('base_url').$this->cfg('app_key'));
        if ($token = Cache::get($cacheKey)) {
            return $token;
        }

        try {
            $res = $this->http()->withHeaders(['username' => $this->cfg('username'), 'password' => $this->cfg('password')])
                ->post($this->url('/tokenized/checkout/token/grant'), [
                    'app_key' => $this->cfg('app_key'),
                    'app_secret' => $this->cfg('app_secret'),
                ])->json();
        } catch (Throwable) {
            throw new GatewayException('Could not reach bKash.');
        }

        if (empty($res['id_token']) || ($res['statusCode'] ?? '0000') !== '0000') {
            throw new GatewayException('bKash refused the token request: '.($res['statusMessage'] ?? 'unknown error'));
        }

        Cache::put($cacheKey, $res['id_token'], max(60, (int) ($res['expires_in'] ?? 3600) - 120));

        return $res['id_token'];
    }

    /** @return array<string,mixed> */
    private function post(string $path, array $body): array
    {
        try {
            $res = $this->http()->withHeaders(['Authorization' => $this->token(), 'X-APP-Key' => $this->cfg('app_key')])
                ->post($this->url($path), $body);
        } catch (GatewayException $e) {
            throw $e;
        } catch (Throwable) {
            throw new GatewayException('Could not reach bKash.');
        }

        $json = $res->json();
        if (! is_array($json)) {
            throw new GatewayException('bKash returned an unreadable response.');
        }

        return $json;
    }
}
