<?php

namespace Tests\Feature\Admin;

use App\Enums\EnrollmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\AccessService;

class PaymentTest extends AdminTestCase
{
    private function manualPayment(array $order = [], array $payment = []): Payment
    {
        $course = Course::factory()->create();
        $order = Order::factory()->create($order + ['course_id' => $course->id, 'status' => OrderStatus::Review]);

        return Payment::factory()->manual()->create($payment + ['order_id' => $order->id]);
    }

    public function test_approve_grants_premium_and_marks_paid(): void
    {
        $payment = $this->manualPayment();
        $order = $payment->order;
        $access = app(AccessService::class);
        $this->assertFalse($access->hasPremium($order->user, $order->course));

        $this->asAdmin()->post(route('admin.payments.approve', $payment), ['note' => 'TrxID checked'])->assertRedirect(route('admin.payments.show', $payment));

        $this->assertSame(PaymentStatus::Success, $payment->fresh()->status);
        $this->assertSame($this->admin->id, $payment->fresh()->verified_by);
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertTrue($access->hasPremium($order->user->fresh(), $order->course));
        $this->assertStringContainsString('TrxID checked', $order->fresh()->admin_note);
        $this->assertDatabaseHas('admin_activity_logs', ['action' => 'payment.approved']);
    }

    public function test_approve_twice_does_not_double_count_coupon(): void
    {
        $coupon = Coupon::factory()->create();
        $payment = $this->manualPayment(['coupon_id' => $coupon->id, 'coupon_code' => $coupon->code]);
        $this->asAdmin()->post(route('admin.payments.approve', $payment));
        $this->asAdmin()->post(route('admin.payments.approve', $payment))->assertSessionHas('info');
        $this->assertSame(1, $coupon->fresh()->used_count);
    }

    public function test_reject_does_not_grant_premium(): void
    {
        $payment = $this->manualPayment();
        $order = $payment->order;

        $this->asAdmin()->post(route('admin.payments.reject', $payment), [])->assertSessionHasErrors('note');
        $this->asAdmin()->post(route('admin.payments.reject', $payment), ['note' => 'TrxID not found'])->assertRedirect();

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame('TrxID not found', $payment->fresh()->failure_reason);
        $this->assertSame(OrderStatus::Failed, $order->fresh()->status);
        $this->assertFalse(app(AccessService::class)->hasPremium($order->user->fresh(), $order->course));
        $this->assertDatabaseMissing('enrollments', ['user_id' => $order->user_id, 'course_id' => $order->course_id]);
    }

    public function test_underpaid_payment_cannot_be_approved(): void
    {
        $payment = $this->manualPayment([], ['amount' => 100]);
        $this->asAdmin()->post(route('admin.payments.approve', $payment))->assertSessionHas('error');
        $this->assertNotSame(PaymentStatus::Success, $payment->fresh()->status);
        $this->assertDatabaseMissing('enrollments', ['user_id' => $payment->order->user_id]);
    }

    public function test_rejected_payment_can_be_approved_later(): void
    {
        $payment = $this->manualPayment();
        $this->asAdmin()->post(route('admin.payments.reject', $payment), ['note' => 'unclear']);
        $this->asAdmin()->post(route('admin.payments.approve', $payment->fresh()))->assertRedirect();
        $this->assertSame(OrderStatus::Paid, $payment->order->fresh()->status);
    }

    public function test_refund_marks_order_refunded_and_revokes_access(): void
    {
        $payment = $this->manualPayment();
        $order = $payment->order;
        $this->asAdmin()->post(route('admin.payments.approve', $payment));

        $this->asAdmin()->post(route('admin.orders.refund', $order), [])->assertSessionHasErrors('note');
        $this->asAdmin()->post(route('admin.orders.refund', $order), ['note' => 'Student request'])->assertRedirect();

        $this->assertSame(OrderStatus::Refunded, $order->fresh()->status);
        $this->assertSame(EnrollmentStatus::Revoked, $order->user->enrollments()->first()->status);
        $this->assertFalse(app(AccessService::class)->hasPremium($order->user->fresh(), $order->course));
    }

    public function test_unpaid_order_cannot_be_refunded(): void
    {
        $order = Order::factory()->create();
        $this->asAdmin()->post(route('admin.orders.refund', $order), ['note' => 'nope'])->assertSessionHas('error');
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_queue_lists_only_manual_payments_needing_review_and_filters_work(): void
    {
        $manual = $this->manualPayment([], ['transaction_id' => 'MANUALTRX1']);
        Payment::factory()->create(['order_id' => Order::factory()->create()->id, 'status' => PaymentStatus::Success, 'transaction_id' => 'SANDBOXTRX']);

        $this->asAdmin()->get(route('admin.payments.index', ['view' => 'queue']))->assertOk()->assertSee('MANUALTRX1')->assertDontSee('SANDBOXTRX');
        $this->asAdmin()->get(route('admin.payments.index', ['gateway' => 'sandbox']))->assertOk()->assertSee('SANDBOXTRX')->assertDontSee('MANUALTRX1');
        $this->asAdmin()->get(route('admin.orders.index', ['status' => 'review', 'gateway' => PaymentGateway::ManualBkash->value]))->assertOk()->assertSee($manual->order->order_number);
        $this->asAdmin()->get(route('admin.orders.index', ['status' => 'paid']))->assertOk()->assertDontSee($manual->order->order_number);
    }

    public function test_payload_is_read_only_and_secrets_are_redacted(): void
    {
        $payment = $this->manualPayment([], ['payload' => ['trxID' => 'ABC123', 'store_passwd' => 'SUPERSECRET', 'nested' => ['api_key' => 'KEY999', 'card_no' => '4111111111111111'], 'status' => 'VALID']]);
        $this->asAdmin()->get(route('admin.payments.show', $payment))->assertOk()
            ->assertSee('ABC123')->assertSee('[redacted]')->assertDontSee('SUPERSECRET')->assertDontSee('KEY999')->assertDontSee('4111111111111111');
        $this->assertSame('SUPERSECRET', $payment->fresh()->payload['store_passwd']); // never modified
    }

    public function test_students_cannot_approve_payments(): void
    {
        $payment = $this->manualPayment();
        $this->actingAs(User::factory()->create())->post(route('admin.payments.approve', $payment))->assertForbidden();
        $this->assertNotSame(OrderStatus::Paid, $payment->order->fresh()->status);
    }
}
