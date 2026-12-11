<?php

namespace App\Services\Payments;

use App\Enums\EnrollmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentGateway as Gateway;
use App\Enums\PaymentStatus;
use App\Exceptions\FulfilmentException;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\PriceQuote;
use Illuminate\Support\Facades\DB;

/** Creates orders (amounts always from PricingService) and starts payments. */
class CheckoutService
{
    public const EXPIRED_MESSAGE = 'This order has expired because its price may have changed. Please start a new order from the course page.';

    public function __construct(
        private readonly GatewayManager $gateways,
        private readonly EnrollmentService $enrollments,
        private readonly PaymentProcessor $processor,
    ) {}

    public function hasActiveEnrollment(User $user, Course $course): bool
    {
        return Enrollment::query()->where('user_id', $user->id)->where('course_id', $course->id)
            ->where('status', EnrollmentStatus::Active->value)->exists();
    }

    /**
     * Idempotent: a double click, refresh or retry reuses the open pending order for the same
     * user, course, coupon and total instead of piling up duplicates.
     */
    public function createOrder(User $user, Course $course, PriceQuote $quote): Order
    {
        return DB::transaction(function () use ($user, $course, $quote) {
            User::query()->lockForUpdate()->findOrFail($user->id);

            $existing = Order::query()
                ->where('user_id', $user->id)->where('course_id', $course->id)
                ->where('status', OrderStatus::Pending->value)
                ->where('total', $quote->total)->where('subtotal', $quote->subtotal)->where('discount', $quote->discount)
                ->when($quote->coupon, fn ($q) => $q->where('coupon_id', $quote->coupon->id), fn ($q) => $q->whereNull('coupon_id'))
                ->where('created_at', '>=', now()->subDay())
                ->latest('id')->first();

            if ($existing) {
                return $existing;
            }

            return Order::query()->forceCreate([
                'user_id' => $user->id,
                'course_id' => $course->id,
                'coupon_id' => $quote->coupon?->id,
                'coupon_code' => $quote->coupon?->code,
                'subtotal' => $quote->subtotal,
                'discount' => $quote->discount,
                'total' => $quote->total,
                'currency' => config('payment.currency', 'BDT'),
                'status' => OrderStatus::Pending,
            ]);
        });
    }

    /** 100% coupon: zero-amount Free payment, fulfilled through the normal path. */
    public function completeFree(Order $order): void
    {
        if ($order->isPaid()) {
            return;
        }

        $payment = Payment::query()->forceCreate([
            'order_id' => $order->id,
            'gateway' => Gateway::Free,
            'status' => PaymentStatus::Initiated,
            'amount' => '0.00',
            'currency' => $order->currency,
        ]);

        try {
            $this->enrollments->fulfilOrder($order, $payment);
            $this->processor->notifyPaid($order->refresh());
        } catch (FulfilmentException) {
            // Free orders cannot mismatch; a refunded order is the only possibility. Nothing to grant.
        }
    }

    /** True when an unpaid order is too old to be paid at its recorded price (see payment.order_expiry_days). */
    public function isExpired(Order $order): bool
    {
        $days = max(1, (int) config('payment.order_expiry_days', 7));

        return in_array($order->status, [OrderStatus::Pending, OrderStatus::Failed], true)
            && $order->created_at !== null
            && $order->created_at->lt(now()->subDays($days));
    }

    /**
     * Start paying an existing pending order. Returns the URL to redirect the buyer to.
     *
     * @throws GatewayException
     */
    public function beginPayment(Order $order, Gateway $gateway): string
    {
        if ($order->status !== OrderStatus::Pending && $order->status !== OrderStatus::Failed) {
            throw new GatewayException('This order can no longer be paid.');
        }
        if ($this->isExpired($order)) {
            throw new GatewayException(self::EXPIRED_MESSAGE);
        }
        if (! $this->gateways->isAvailable($gateway)) {
            throw new GatewayException('This payment method is not available right now.');
        }

        if ($order->status === OrderStatus::Failed) {
            $order->forceFill(['status' => OrderStatus::Pending])->save();
        }

        if ($this->gateways->isManual($gateway)) {
            return route('orders.manual.show', [$order, $gateway === Gateway::ManualBkash ? 'bkash' : 'nagad']);
        }

        $payment = Payment::query()->forceCreate([
            'order_id' => $order->id,
            'gateway' => $gateway,
            'status' => PaymentStatus::Initiated,
            'amount' => $order->total,
            'currency' => $order->currency,
        ]);

        try {
            $url = $this->gateways->driver($gateway)->initiate($order, $payment);
        } catch (GatewayException $e) {
            $payment->forceFill(['status' => PaymentStatus::Failed, 'failure_reason' => 'Could not start the payment.'])->save();
            throw $e;
        }

        $payment->forceFill(['status' => PaymentStatus::Pending])->save();

        return $url;
    }

    /** Buyer cancels their own unpaid order. Open (non-manual-review) payments are cancelled too. */
    public function cancelOrder(Order $order): bool
    {
        return DB::transaction(function () use ($order) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($locked->status !== OrderStatus::Pending) {
                return false;
            }
            $locked->forceFill(['status' => OrderStatus::Cancelled])->save();
            $locked->payments()->whereIn('status', [PaymentStatus::Initiated->value, PaymentStatus::Pending->value])
                ->update(['status' => PaymentStatus::Cancelled->value, 'failure_reason' => 'Order cancelled by the buyer.']);

            return true;
        });
    }
}
