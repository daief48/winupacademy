<?php

namespace App\Services\Payments\Gateways;

use App\Enums\PaymentGateway as Gateway;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\GatewayException;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\VerificationResult;

/**
 * Simulated gateway for local development and tests. Never available outside APP_ENV local/testing.
 * The pay page records the buyer's choice in payments.payload; verify() then reads it server-side, so the
 * rest of the pipeline (settle -> fulfilOrder) is identical to the real gateways.
 */
class SandboxGateway implements PaymentGateway
{
    public function key(): Gateway
    {
        return Gateway::Sandbox;
    }

    public function isAvailable(): bool
    {
        return self::permitted();
    }

    /** Single source of truth (gateway, controller, routes): local/testing env AND the explicit flag, never production. */
    public static function permitted(): bool
    {
        return ! app()->isProduction()
            && app()->environment('local', 'testing')
            && (bool) config('payment.sandbox.enabled');
    }

    public function initiate(Order $order, Payment $payment): string
    {
        if (! $this->isAvailable()) {
            throw new GatewayException('The sandbox gateway is disabled.');
        }
        $payment->forceFill(['payload' => ['reference' => 'SBX'.$payment->id]])->save();

        return route('payment.sandbox.show', $payment);
    }

    public function verify(Payment $payment, array $input): VerificationResult
    {
        if (! $this->isAvailable()) {
            throw new GatewayException('The sandbox gateway is disabled.');
        }

        $sim = ($payment->payload ?? [])['sandbox'] ?? null;
        if (! is_array($sim) || empty($sim['outcome'])) {
            return new VerificationResult(VerificationResult::PENDING);
        }

        return match ($sim['outcome']) {
            'success' => new VerificationResult(
                VerificationResult::PAID,
                amount: (string) ($sim['amount'] ?? $payment->amount),
                currency: (string) ($sim['currency'] ?? $payment->currency),
                gatewayPaymentId: 'SBX'.$payment->id,
                transactionId: 'SBXTRX'.$payment->id,
                payload: ['simulated' => true] + $sim,
            ),
            'cancel' => new VerificationResult(VerificationResult::CANCELLED, payload: $sim),
            default => new VerificationResult(VerificationResult::FAILED, payload: $sim, reason: 'Simulated failure.'),
        };
    }
}
