<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\FulfilmentException;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PdfGrant;
use App\Models\QuizAccess;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * The ONLY code allowed to mark orders paid, create/revoke enrollments, or bump coupon usage.
 * Gateways, webhooks and the admin approval screen must all go through here.
 */
class EnrollmentService
{
    /**
     * Mark an order paid and grant (or reactivate) the enrollment. Idempotent and race-safe:
     * callbacks, IPNs and admin clicks can all call it repeatedly for the same order.
     *
     * The CALLER must already have verified the payment with the gateway (or the admin must have
     * checked the TrxID); this method trusts that $payment represents money actually received.
     *
     * - Already-paid order + same successful payment: no-op, returns the enrollment (never re-activates
     *   an enrollment an admin revoked).
     * - Already-paid order + a DIFFERENT payment: that payment is set to 'review' (possible double charge).
     * - Payment amount/currency below order total: order and payment go to 'review', FulfilmentException thrown.
     * - Refunded order: FulfilmentException.
     *
     * @throws FulfilmentException
     */
    public function fulfilOrder(Order $order, Payment $payment, ?User $verifiedBy = null): void
    {
        $problem = null;

        DB::transaction(function () use ($order, $payment, $verifiedBy, &$problem) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $pay = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($pay->order_id !== $locked->id) {
                throw FulfilmentException::paymentOrderMismatch();
            }
            if ($locked->status === OrderStatus::Refunded) {
                throw FulfilmentException::orderRefunded();
            }

            // Serialise all fulfilments for one buyer so the unique (user, course) row cannot race.
            // A no-login course order has no user; there is nothing to lock or enrol for it.
            if ($locked->user_id !== null) {
                User::query()->lockForUpdate()->findOrFail($locked->user_id);
            }

            if ($locked->isPaid()) {
                if ($pay->status !== PaymentStatus::Success) {
                    $pay->forceFill([
                        'status' => PaymentStatus::Review,
                        'failure_reason' => 'Duplicate payment for an already paid order.',
                    ])->save();
                }

                // Do not revive access an admin may have revoked; just ensure it exists.
                $this->grantForOrder($locked, allowReactivate: false);

                return;
            }

            if (Money::toPaisa($pay->amount) < Money::toPaisa($locked->total) || $pay->currency !== $locked->currency) {
                $pay->forceFill(['status' => PaymentStatus::Review, 'failure_reason' => 'Amount or currency mismatch.'])->save();
                $locked->forceFill(['status' => OrderStatus::Review])->save();
                $problem = FulfilmentException::amountMismatch();

                return;
            }

            // Coupon limits were only checked at quote time; re-check under a row lock so concurrent payments of
            // several pending orders cannot over-redeem. An admin decision (verifiedBy) overrides the limit.
            $coupon = null;
            if ($locked->coupon_id !== null && $locked->coupon_counted_at === null) {
                $coupon = Coupon::query()->lockForUpdate()->find($locked->coupon_id);

                if ($coupon && $verifiedBy === null && ($reason = $this->couponLimitReason($coupon, $locked))) {
                    $pay->forceFill(['status' => PaymentStatus::Review, 'failure_reason' => $reason])->save();
                    $locked->forceFill(['status' => OrderStatus::Review])->save();
                    $problem = FulfilmentException::couponLimitReached();

                    return;
                }
            }

            $pay->forceFill([
                'status' => PaymentStatus::Success,
                'failure_reason' => null,
                'verified_at' => now(),
                'verified_by' => $verifiedBy?->id ?? $pay->verified_by,
            ])->save();

            $locked->forceFill(['status' => OrderStatus::Paid, 'paid_at' => now()])->save();

            if ($coupon !== null) {
                $coupon->increment('used_count');
                $locked->forceFill(['coupon_counted_at' => now()])->save();
            }

            $this->grantForOrder($locked, allowReactivate: true);
        }, 3);

        $order->refresh();
        $payment->refresh();

        if ($problem) {
            throw $problem;
        }
    }

    private function couponLimitReason(Coupon $coupon, Order $order): ?string
    {
        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            return 'Coupon usage limit reached before this payment was settled.';
        }
        if ($coupon->per_user_limit !== null) {
            $used = Order::query()->where('coupon_id', $coupon->id)->where('user_id', $order->user_id)
                ->whereNotNull('coupon_counted_at')->where('id', '!=', $order->id)->count();
            if ($used >= $coupon->per_user_limit) {
                return 'Per-user coupon limit reached before this payment was settled.';
            }
        }

        return null;
    }

    /** Admin grant without an order (e.g. scholarship). Idempotent; reactivates a revoked enrollment. */
    public function grant(User $user, Course $course, ?Order $order = null): Enrollment
    {
        return DB::transaction(function () use ($user, $course, $order) {
            User::query()->lockForUpdate()->findOrFail($user->id);

            return $this->upsertActive($user->id, $course->id, $order?->id);
        }, 3);
    }

    public function revoke(Enrollment $enrollment): Enrollment
    {
        if ($enrollment->status !== EnrollmentStatus::Revoked) {
            $enrollment->forceFill(['status' => EnrollmentStatus::Revoked, 'revoked_at' => now()])->save();
        }

        return $enrollment;
    }

    /** Mark an order refunded and revoke access unless the buyer has another paid order for the course. */
    public function refundOrder(Order $order, ?string $note = null): void
    {
        DB::transaction(function () use ($order, $note) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->status === OrderStatus::Refunded) {
                return;
            }

            $locked->forceFill([
                'status' => OrderStatus::Refunded,
                'refunded_at' => now(),
                'admin_note' => $note ?? $locked->admin_note,
            ])->save();

            $enrollment = Enrollment::query()->where('user_id', $locked->user_id)
                ->where('course_id', $locked->course_id)->lockForUpdate()->first();

            if ($enrollment && $enrollment->order_id === $locked->id) {
                $other = Order::query()->where('user_id', $locked->user_id)->where('course_id', $locked->course_id)
                    ->where('status', OrderStatus::Paid)->where('id', '!=', $locked->id)->first();

                if ($other) {
                    $enrollment->forceFill(['order_id' => $other->id])->save();
                } else {
                    $this->revoke($enrollment);
                }
            }
        }, 3);

        $order->refresh();
    }

    /**
     * Reject a payment (e.g. manual TrxID not found). The payment becomes 'failed'; its order becomes
     * 'failed' only when nothing else on it is still open. Has no effect on an already successful payment.
     */
    public function rejectPayment(Payment $payment, ?User $by = null, ?string $reason = null): void
    {
        DB::transaction(function () use ($payment, $by, $reason) {
            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);
            $pay = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($pay->status === PaymentStatus::Success) {
                return;
            }

            $pay->forceFill([
                'status' => PaymentStatus::Failed,
                'failure_reason' => $reason,
                'verified_by' => $by?->id,
                'verified_at' => now(),
            ])->save();

            $stillOpen = $order->payments()->where('id', '!=', $pay->id)
                ->whereIn('status', [PaymentStatus::Initiated, PaymentStatus::Pending, PaymentStatus::Review])->exists();

            if (! $stillOpen && in_array($order->status, [OrderStatus::Pending, OrderStatus::Review], true)) {
                $order->forceFill(['status' => OrderStatus::Failed])->save();
            }
        }, 3);

        $payment->refresh();
    }

    /** Grant access for a settled order: a course Enrollment, or (for a quiz order) activate the buyer + a QuizAccess row. */
    private function grantForOrder(Order $order, bool $allowReactivate): void
    {
        if ($order->isForBundle()) {
            $user = User::query()->find($order->user_id);
            if ($user && ! $user->is_active) {
                $user->forceFill(['is_active' => true])->save();
            }
            $bundle = $order->bundle()->with('quizzes:id')->first();
            foreach (($bundle?->quizzes ?? collect()) as $quiz) {
                $this->upsertQuizAccess($order->user_id, (int) $quiz->id, $order->id, $allowReactivate);
            }

            return;
        }

        if ($order->isForQuiz()) {
            $user = User::query()->find($order->user_id);
            if ($user && ! $user->is_active) {
                $user->forceFill(['is_active' => true])->save();
            }
            $this->upsertQuizAccess($order->user_id, (int) $order->quiz_id, $order->id, $allowReactivate);

            return;
        }

        if ($order->isForPdf()) {
            $user = User::query()->find($order->user_id);
            if ($user && ! $user->is_active) {
                $user->forceFill(['is_active' => true])->save();
            }
            $this->upsertPdfGrant($order->user_id, (int) $order->pdf_id, $order->id, $allowReactivate);

            return;
        }

        // A no-login course purchase has no account to enrol: the paid order itself is the record
        // (course delivery is handled off-site). Nothing to grant here.
        if ($order->user_id === null) {
            return;
        }

        if ($allowReactivate) {
            $this->upsertActive($order->user_id, (int) $order->course_id, $order->id);

            return;
        }

        // Already-paid course order: keep whatever enrollment exists (don't revive a revoked one).
        Enrollment::query()->where('user_id', $order->user_id)->where('course_id', $order->course_id)->first()
            ?? $this->upsertActive($order->user_id, (int) $order->course_id, $order->id);
    }

    private function upsertQuizAccess(int $userId, int $quizId, ?int $orderId, bool $allowReactivate): QuizAccess
    {
        $access = QuizAccess::query()->where('user_id', $userId)->where('quiz_id', $quizId)->first();

        if (! $access) {
            return QuizAccess::query()->forceCreate([
                'user_id' => $userId,
                'quiz_id' => $quizId,
                'order_id' => $orderId,
                'status' => 'active',
                'granted_at' => now(),
            ]);
        }

        if ($allowReactivate && $access->status !== 'active') {
            $access->forceFill([
                'status' => 'active',
                'revoked_at' => null,
                'granted_at' => now(),
                'order_id' => $orderId ?? $access->order_id,
            ])->save();
        }

        return $access;
    }

    private function upsertPdfGrant(int $userId, int $pdfId, ?int $orderId, bool $allowReactivate): PdfGrant
    {
        $grant = PdfGrant::query()->where('user_id', $userId)->where('pdf_id', $pdfId)->first();

        if (! $grant) {
            return PdfGrant::query()->forceCreate([
                'user_id' => $userId,
                'pdf_id' => $pdfId,
                'order_id' => $orderId,
                'status' => 'active',
                'granted_at' => now(),
            ]);
        }

        if ($allowReactivate && $grant->status !== 'active') {
            $grant->forceFill([
                'status' => 'active',
                'revoked_at' => null,
                'granted_at' => now(),
                'order_id' => $orderId ?? $grant->order_id,
            ])->save();
        }

        return $grant;
    }

    private function upsertActive(int $userId, int $courseId, ?int $orderId): Enrollment
    {
        $enrollment = Enrollment::query()->where('user_id', $userId)->where('course_id', $courseId)->first();

        if (! $enrollment) {
            return Enrollment::query()->forceCreate([
                'user_id' => $userId,
                'course_id' => $courseId,
                'order_id' => $orderId,
                'status' => EnrollmentStatus::Active,
                'enrolled_at' => now(),
            ]);
        }

        if ($enrollment->status !== EnrollmentStatus::Active) {
            $enrollment->forceFill([
                'status' => EnrollmentStatus::Active,
                'revoked_at' => null,
                'enrolled_at' => now(),
                'order_id' => $orderId ?? $enrollment->order_id,
            ])->save();
        } elseif ($enrollment->order_id === null && $orderId !== null) {
            $enrollment->forceFill(['order_id' => $orderId])->save();
        }

        return $enrollment;
    }
}
