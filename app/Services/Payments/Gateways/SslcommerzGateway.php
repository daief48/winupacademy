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
 * SSLCommerz hosted checkout. Browser POSTs and IPNs are never trusted: every success is confirmed with the
 * validation API (val_id) and tran_id / amount / currency are compared. NOT yet exercised against the live sandbox.
 */
class SslcommerzGateway implements PaymentGateway
{
    public function key(): Gateway
    {
        return Gateway::Sslcommerz;
    }

    public function isAvailable(): bool
    {
        return filled(config('payment.sslcommerz.store_id')) && filled(config('payment.sslcommerz.store_password'));
    }

    public function initiate(Order $order, Payment $payment): string
    {
        $this->ensureAvailable();
        $user = $order->user ?? $order->user()->first();
        $reference = 'WU'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT).Str::upper(Str::random(8));

        try {
            $res = Http::timeout((int) config('payment.http.timeout', 20))->asForm()->acceptJson()->post($this->host().'/gwprocess/v4/api.php', [
                'store_id' => config('payment.sslcommerz.store_id'),
                'store_passwd' => config('payment.sslcommerz.store_password'),
                'total_amount' => Money::fromPaisa(Money::toPaisa($order->total)),
                'currency' => $order->currency,
                'tran_id' => $reference,
                'success_url' => route('payment.sslcommerz.success'),
                'fail_url' => route('payment.sslcommerz.fail'),
                'cancel_url' => route('payment.sslcommerz.cancel'),
                'ipn_url' => route('payment.sslcommerz.ipn'),
                'cus_name' => $user->name,
                'cus_email' => $user->email,
                'cus_add1' => 'Dhaka',
                'cus_city' => 'Dhaka',
                'cus_country' => 'Bangladesh',
                'cus_phone' => $user->phone ?: '01700000000',
                'shipping_method' => 'NO',
                'num_of_item' => 1,
                'product_name' => Str::limit($order->course?->title ?? 'Course', 90, ''),
                'product_category' => 'Education',
                'product_profile' => 'non-physical-goods',
                'value_a' => $order->order_number,
            ])->json();
        } catch (Throwable) {
            throw new GatewayException('Could not reach SSLCommerz.');
        }

        if (($res['status'] ?? null) !== 'SUCCESS' || empty($res['GatewayPageURL'])) {
            throw new GatewayException('SSLCommerz did not start the session: '.($res['failedreason'] ?? 'unknown error'));
        }

        $payment->forceFill([
            'transaction_id' => $reference,
            'gateway_payment_id' => $res['sessionkey'] ?? null,
            'payload' => ['reference' => $reference],
        ])->save();

        return $res['GatewayPageURL'];
    }

    /**
     * $input: ['val_id' => ..., 'callback' => 'success'|'fail'|'cancel'|'ipn']. Only val_id/callback are read.
     */
    public function verify(Payment $payment, array $input): VerificationResult
    {
        $this->ensureAvailable();
        $callback = (string) ($input['callback'] ?? 'success');
        $valId = (string) ($input['val_id'] ?? '');

        // fail / cancel / IPN without val_id: ask SSLCommerz whether this tran_id was actually paid.
        if ($valId === '') {
            $valId = $this->findValidValId((string) $payment->transaction_id) ?? '';
        }

        if ($valId === '') {
            return match ($callback) {
                'cancel' => new VerificationResult(VerificationResult::CANCELLED),
                'fail' => new VerificationResult(VerificationResult::FAILED),
                default => new VerificationResult(VerificationResult::PENDING),
            };
        }

        $res = $this->get('/validator/api/validationserverAPI.php', ['val_id' => $valId]);

        if (($res['tran_id'] ?? null) !== $payment->transaction_id) {
            return new VerificationResult(VerificationResult::INVALID, payload: $res);
        }

        $status = $res['status'] ?? '';
        if (! in_array($status, ['VALID', 'VALIDATED'], true)) {
            return new VerificationResult(
                $status === 'PENDING' ? VerificationResult::PENDING : VerificationResult::FAILED,
                payload: $res,
                reason: 'SSLCommerz status: '.$status,
            );
        }

        $amount = $res['currency_amount'] ?? $res['amount'] ?? null;
        $currency = $res['currency_type'] ?? $res['currency'] ?? null;

        return new VerificationResult(
            ((string) ($res['risk_level'] ?? '0')) === '1' ? VerificationResult::REVIEW : VerificationResult::PAID,
            amount: $amount !== null ? Money::fromPaisa(Money::toPaisa($amount)) : null,
            currency: $currency,
            gatewayPaymentId: $payment->gateway_payment_id,
            payload: $res + ['val_id' => $valId],
            reason: 'SSLCommerz flagged this transaction as risky.',
        );
    }

    private function findValidValId(string $tranId): ?string
    {
        if ($tranId === '') {
            return null;
        }
        try {
            $res = $this->get('/validator/api/merchantTransIDvalidationAPI.php', ['tran_id' => $tranId]);
        } catch (GatewayException) {
            return null;
        }
        foreach ($res['element'] ?? [] as $row) {
            if (in_array($row['status'] ?? '', ['VALID', 'VALIDATED'], true) && ! empty($row['val_id'])) {
                return (string) $row['val_id'];
            }
        }

        return null;
    }

    private function ensureAvailable(): void
    {
        if (! $this->isAvailable()) {
            throw new GatewayException('SSLCommerz is not configured.');
        }
    }

    private function host(): string
    {
        return config('payment.sslcommerz.sandbox') ? 'https://sandbox.sslcommerz.com' : 'https://securepay.sslcommerz.com';
    }

    /** @return array<string,mixed> */
    private function get(string $path, array $query): array
    {
        try {
            $res = Http::timeout((int) config('payment.http.timeout', 20))->acceptJson()->get($this->host().$path, $query + [
                'store_id' => config('payment.sslcommerz.store_id'),
                'store_passwd' => config('payment.sslcommerz.store_password'),
                'format' => 'json',
            ]);
        } catch (Throwable) {
            throw new GatewayException('Could not reach SSLCommerz.');
        }
        $json = $res->json();
        if (! is_array($json)) {
            throw new GatewayException('SSLCommerz returned an unreadable response.');
        }

        return $json;
    }
}
