<?php

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentGateway as Gateway;
use App\Enums\PaymentStatus;
use App\Exceptions\FulfilmentException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\EnrollmentService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Manual bKash / Nagad "Send Money" with TrxID. Buyer submits; an admin approves or rejects.
 * Premium is granted only by approve() -> EnrollmentService::fulfilOrder.
 */
class ManualPaymentService
{
    public const TRX_PATTERN = '/^[A-Z0-9]{8,12}$/';

    public const PHONE_PATTERN = '/^(?:\+?88)?01[3-9]\d{8}$/';

    public function __construct(
        private readonly EnrollmentService $enrollments,
        private readonly PaymentProcessor $processor,
        private readonly GatewayManager $gateways,
    ) {}

    /**
     * Record a buyer's claim as a Payment in `review`. Order moves to `review`.
     *
     * @throws InvalidArgumentException buyer-safe message (format, reuse, order state)
     */
    public function submit(Order $order, Gateway $gateway, string $senderNumber, string $trxId): Payment
    {
        if (! $this->gateways->isManual($gateway) || ! $this->gateways->isAvailable($gateway)) {
            throw new InvalidArgumentException('This payment method is not available right now.');
        }

        $trx = Payment::normaliseTrxId($trxId);
        $sender = preg_replace('/[\s().-]+/', '', $senderNumber);

        if (! preg_match(self::TRX_PATTERN, $trx)) {
            throw new InvalidArgumentException('The TrxID should be 8 to 12 letters and digits, exactly as shown in your payment SMS.');
        }
        if (! preg_match(self::PHONE_PATTERN, $sender)) {
            throw new InvalidArgumentException('Enter the sender number as a valid Bangladeshi mobile number.');
        }

        // Store the canonical local form 01XXXXXXXXX (accepts +8801..., 8801... too).
        $sender = (string) preg_replace('/^\+?88(?=01)/', '', $sender);

        // The unique(gateway, transaction_id) index cannot span manual_bkash + manual_nagad, so serialise the
        // check-then-insert per normalised TrxID. (Needs a cache store with atomic locks, see docs/DEPLOYMENT.md.)
        try {
            $lock = Cache::lock('manual-trx:'.$trx, 15);
            $lock->block(10);
        } catch (LockTimeoutException) {
            throw new InvalidArgumentException('Another submission with this TrxID is being processed. Please try again in a moment.');
        }

        try {
            return DB::transaction(function () use ($order, $gateway, $sender, $trx) {
                $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

                if (! in_array($locked->status, [OrderStatus::Pending, OrderStatus::Failed], true)) {
                    throw new InvalidArgumentException('This order is not waiting for payment.');
                }
                if (app(CheckoutService::class)->isExpired($locked)) {
                    throw new InvalidArgumentException(CheckoutService::EXPIRED_MESSAGE);
                }
                if ($locked->payments()->where('status', PaymentStatus::Review->value)
                    ->whereIn('gateway', [Gateway::ManualBkash->value, Gateway::ManualNagad->value])->exists()) {
                    throw new InvalidArgumentException('A payment for this order is already waiting for verification.');
                }
                // A TrxID can pay for one order only, on either manual method (rejected ones stay reserved).
                if (Payment::query()->whereIn('gateway', [Gateway::ManualBkash->value, Gateway::ManualNagad->value])
                    ->where('transaction_id', $trx)->exists()) {
                    throw new InvalidArgumentException('This TrxID has already been submitted. Check the number or contact support.');
                }

                $payment = Payment::query()->forceCreate([
                    'order_id' => $locked->id,
                    'gateway' => $gateway,
                    'status' => PaymentStatus::Review,
                    'amount' => $locked->total,
                    'currency' => $locked->currency,
                    'transaction_id' => $trx,
                    'sender_number' => $sender,
                ]);
                $locked->forceFill(['status' => OrderStatus::Review])->save();

                return $payment;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw new InvalidArgumentException('This TrxID has already been submitted. Check the number or contact support.');
        } finally {
            $lock->release();
        }
    }

    /**
     * Admin approval after checking the TrxID in the merchant app. Idempotent.
     *
     * @throws FulfilmentException when the order cannot be fulfilled (refunded, ...)
     * @throws InvalidArgumentException when the payment is not a manual payment
     */
    public function approve(Payment $payment, User $admin): Payment
    {
        $this->assertManual($payment);

        $order = Order::query()->findOrFail($payment->order_id);
        $wasPaid = $order->isPaid();

        $this->enrollments->fulfilOrder($order, $payment, $admin);

        if (! $wasPaid && $order->isPaid()) {
            $this->processor->notifyPaid($order);
        }

        return $payment->refresh();
    }

    public function reject(Payment $payment, User $admin, ?string $reason = null): Payment
    {
        $this->assertManual($payment);
        $this->enrollments->rejectPayment($payment, $admin, $reason ?: 'TrxID could not be verified.');

        return $payment->refresh();
    }

    private function assertManual(Payment $payment): void
    {
        if (! $this->gateways->isManual($payment->gateway)) {
            throw new InvalidArgumentException('Not a manual payment.');
        }
    }
}
