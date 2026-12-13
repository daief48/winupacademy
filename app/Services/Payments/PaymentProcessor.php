<?php

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\FulfilmentException;
use App\Models\Order;
use App\Models\Payment;
use App\Notifications\Payment\OrderPaid;
use App\Services\EnrollmentService;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * The single path every online confirmation (callback, IPN, sandbox) goes through:
 * gateway->verify() (server-to-server) -> settle() -> EnrollmentService::fulfilOrder().
 */
class PaymentProcessor
{
    public function __construct(
        private readonly GatewayManager $gateways,
        private readonly EnrollmentService $enrollments,
    ) {}

    /** @param array<string,mixed> $input untrusted callback data, only used to locate the remote transaction */
    public function process(Payment $payment, array $input = []): SettlementOutcome
    {
        $lock = Cache::lock('payment-settle:'.$payment->id, 30);

        try {
            return $lock->block(10, function () use ($payment, $input) {
                $payment = Payment::query()->findOrFail($payment->id);

                // Already finished: replays (double callback + IPN) are no-ops and call no gateway.
                if ($payment->status === PaymentStatus::Success) {
                    return SettlementOutcome::Paid;
                }

                try {
                    $result = $this->gateways->driver($payment->gateway)->verify($payment, $input);
                } catch (GatewayException $e) {
                    Log::warning('Payment verification failed', ['payment' => $payment->id, 'gateway' => $payment->gateway->value, 'error' => $e->getMessage()]);
                    if ($payment->status === PaymentStatus::Initiated) {
                        $payment->forceFill(['status' => PaymentStatus::Pending])->save();
                    }

                    return SettlementOutcome::Pending;
                }

                return $this->settle($payment, $result);
            });
        } catch (LockTimeoutException) {
            return SettlementOutcome::Pending;
        }
    }

    public function settle(Payment $payment, VerificationResult $result): SettlementOutcome
    {
        $payment = Payment::query()->findOrFail($payment->id);

        if ($payment->status === PaymentStatus::Success) {
            return SettlementOutcome::Paid;
        }
        if ($result->state === VerificationResult::INVALID) {
            Log::warning('Payment callback did not match its payment', ['payment' => $payment->id]);

            return SettlementOutcome::Ignored;
        }

        $payload = $payment->payload ?? [];
        $payload['verification'] = Redactor::clean($result->payload);
        $payload['verified_state'] = $result->state;
        $payment->forceFill(['payload' => $payload])->save();

        $open = in_array($payment->status, [PaymentStatus::Initiated, PaymentStatus::Pending, PaymentStatus::Cancelled, PaymentStatus::Failed], true);

        switch ($result->state) {
            case VerificationResult::PENDING:
                if ($payment->status === PaymentStatus::Initiated) {
                    $payment->forceFill(['status' => PaymentStatus::Pending])->save();
                }

                return SettlementOutcome::Pending;

            case VerificationResult::FAILED:
            case VerificationResult::CANCELLED:
                $cancelled = $result->state === VerificationResult::CANCELLED;
                if ($open && $payment->status !== PaymentStatus::Review) {
                    $payment->forceFill([
                        'status' => $cancelled ? PaymentStatus::Cancelled : PaymentStatus::Failed,
                        'failure_reason' => $result->reason ?? ($cancelled ? 'Cancelled by the buyer.' : 'The gateway reported a failed payment.'),
                    ])->save();
                }

                return $cancelled ? SettlementOutcome::Cancelled : SettlementOutcome::Failed;
        }

        // PAID or REVIEW from here on: record the verified facts.
        $this->recordVerifiedFacts($payment, $result);
        $payment->refresh();

        if ($payment->status === PaymentStatus::Review && $payment->failure_reason === 'Duplicate gateway transaction id.') {
            return SettlementOutcome::Review;
        }

        if ($result->state === VerificationResult::REVIEW) {
            $payment->forceFill(['status' => PaymentStatus::Review, 'failure_reason' => $result->reason ?? 'Flagged by the gateway.'])->save();
            Order::query()->whereKey($payment->order_id)->where('status', OrderStatus::Pending->value)->update(['status' => OrderStatus::Review->value]);

            return SettlementOutcome::Review;
        }

        $order = Order::query()->findOrFail($payment->order_id);
        $wasPaid = $order->isPaid();

        try {
            $this->enrollments->fulfilOrder($order, $payment);
        } catch (FulfilmentException $e) {
            Log::warning('Order flagged for review', ['order' => $order->order_number, 'reason' => $e->getMessage()]);

            return SettlementOutcome::Review;
        }

        if (! $wasPaid && $payment->fresh()->status === PaymentStatus::Success) {
            $this->notifyPaid($order);
        }

        return $wasPaid && $payment->fresh()->status !== PaymentStatus::Success ? SettlementOutcome::Review : SettlementOutcome::Paid;
    }

    /** Store the amount/currency/ids the GATEWAY reported (never the browser's) on the payment. */
    private function recordVerifiedFacts(Payment $payment, VerificationResult $result): void
    {
        $facts = [];
        if ($result->amount !== null) {
            $facts['amount'] = $result->amount;
        }
        if ($result->currency !== null) {
            $facts['currency'] = $result->currency;
        }
        $payment->forceFill($facts)->save();

        try {
            $payment->forceFill([
                'gateway_payment_id' => $result->gatewayPaymentId ?? $payment->gateway_payment_id,
                'transaction_id' => $result->transactionId ?? $payment->transaction_id,
            ])->save();
        } catch (UniqueConstraintViolationException) {
            // Same gateway transaction already attached to another payment row: never fulfil twice on it.
            $payment->refresh();
            $payment->forceFill(['status' => PaymentStatus::Review, 'failure_reason' => 'Duplicate gateway transaction id.'])->save();
        }
    }

    public function notifyPaid(Order $order): void
    {
        try {
            $order->loadMissing('user', 'course');
            $order->user?->notify(new OrderPaid($order)); // no-login course orders have no user to email
        } catch (\Throwable $e) {
            Log::warning('Order confirmation email failed', ['order' => $order->order_number, 'error' => $e->getMessage()]);
        }
    }
}
