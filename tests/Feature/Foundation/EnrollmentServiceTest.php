<?php

namespace Tests\Feature\Foundation;

use App\Enums\EnrollmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\FulfilmentException;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\EnrollmentService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnrollmentServiceTest extends TestCase
{
    use RefreshDatabase;

    private EnrollmentService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new EnrollmentService;
    }

    private function orderWithPayment(array $order = [], array $payment = []): array
    {
        $order = Order::factory()->create($order);
        $payment = Payment::factory()->create(array_merge(['order_id' => $order->id], $payment));

        return [$order, $payment];
    }

    public function test_fulfilling_marks_everything_paid_and_creates_the_enrollment(): void
    {
        $admin = User::factory()->admin()->create();
        [$order, $payment] = $this->orderWithPayment();

        $enrollment = $this->service->fulfilOrder($order, $payment, $admin);

        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame(PaymentStatus::Success, $payment->status);
        $this->assertSame($admin->id, $payment->verified_by);
        $this->assertNotNull($payment->verified_at);
        $this->assertTrue($enrollment->isActive());
        $this->assertSame($order->id, $enrollment->order_id);
        $this->assertSame($order->user_id, $enrollment->user_id);
    }

    public function test_fulfilling_twice_is_idempotent_and_bumps_the_coupon_once(): void
    {
        $coupon = Coupon::factory()->create();
        [$order, $payment] = $this->orderWithPayment(['coupon_id' => $coupon->id, 'coupon_code' => $coupon->code]);

        $first = $this->service->fulfilOrder($order, $payment);
        $second = $this->service->fulfilOrder(Order::find($order->id), Payment::find($payment->id));

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Enrollment::count());
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertNotNull($order->fresh()->coupon_counted_at);
        $this->assertSame(PaymentStatus::Success, $payment->fresh()->status);
    }

    public function test_a_stale_in_memory_payment_does_not_get_flagged_when_a_callback_races_an_ipn(): void
    {
        [$order, $payment] = $this->orderWithPayment();
        $stale = Payment::find($payment->id); // status still "initiated" in memory

        $this->service->fulfilOrder($order, $payment);
        $this->service->fulfilOrder(Order::find($order->id), $stale);

        $this->assertSame(PaymentStatus::Success, $payment->fresh()->status);
    }

    public function test_replaying_a_paid_order_never_reactivates_a_revoked_enrollment(): void
    {
        [$order, $payment] = $this->orderWithPayment();
        $enrollment = $this->service->fulfilOrder($order, $payment);
        $this->service->revoke($enrollment);

        $this->service->fulfilOrder($order, $payment);

        $this->assertSame(EnrollmentStatus::Revoked, $enrollment->fresh()->status);
    }

    public function test_a_new_paid_order_reactivates_a_revoked_enrollment(): void
    {
        [$order, $payment] = $this->orderWithPayment();
        $enrollment = $this->service->fulfilOrder($order, $payment);
        $this->service->revoke($enrollment);

        [$order2, $payment2] = $this->orderWithPayment(['user_id' => $order->user_id, 'course_id' => $order->course_id]);
        $again = $this->service->fulfilOrder($order2, $payment2);

        $this->assertSame($enrollment->id, $again->id);
        $this->assertSame(EnrollmentStatus::Active, $again->fresh()->status);
        $this->assertNull($again->fresh()->revoked_at);
        $this->assertSame(1, Enrollment::count());
    }

    public function test_underpayment_sends_order_and_payment_to_review_without_granting_access(): void
    {
        [$order, $payment] = $this->orderWithPayment(['total' => 5000], ['amount' => 4000]);

        try {
            $this->service->fulfilOrder($order, $payment);
            $this->fail('Expected FulfilmentException');
        } catch (FulfilmentException) {
        }

        $this->assertSame(OrderStatus::Review, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Review, $payment->fresh()->status);
        $this->assertSame(0, Enrollment::count());
    }

    public function test_a_second_successful_payment_for_a_paid_order_is_flagged_for_review(): void
    {
        [$order, $payment] = $this->orderWithPayment();
        $this->service->fulfilOrder($order, $payment);
        $duplicate = Payment::factory()->create(['order_id' => $order->id]);

        $this->service->fulfilOrder($order, $duplicate);

        $this->assertSame(PaymentStatus::Review, $duplicate->fresh()->status);
        $this->assertSame(1, Enrollment::count());
    }

    public function test_a_payment_from_another_order_is_refused(): void
    {
        [$order] = $this->orderWithPayment();
        [, $foreign] = $this->orderWithPayment();

        $this->expectException(FulfilmentException::class);
        $this->service->fulfilOrder($order, $foreign);
    }

    public function test_refunded_orders_cannot_be_fulfilled(): void
    {
        [$order, $payment] = $this->orderWithPayment();
        $this->service->fulfilOrder($order, $payment);
        $this->service->refundOrder($order);

        $this->expectException(FulfilmentException::class);
        $this->service->fulfilOrder($order, $payment);
    }

    public function test_refund_revokes_access_unless_another_paid_order_covers_the_course(): void
    {
        [$order, $payment] = $this->orderWithPayment();
        $this->service->fulfilOrder($order, $payment);

        [$other, $otherPayment] = $this->orderWithPayment(['user_id' => $order->user_id, 'course_id' => $order->course_id]);
        $this->service->fulfilOrder($other, $otherPayment);

        $this->service->refundOrder($order);
        $enrollment = Enrollment::first();
        $this->assertSame(OrderStatus::Refunded, $order->status);
        $this->assertSame(EnrollmentStatus::Active, $enrollment->status);
        $this->assertSame($other->id, $enrollment->order_id);

        $this->service->refundOrder($other);
        $this->assertSame(EnrollmentStatus::Revoked, $enrollment->fresh()->status);
    }

    public function test_grant_is_idempotent_and_revoke_works(): void
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        $a = $this->service->grant($user, $course);
        $b = $this->service->grant($user, $course);
        $this->assertSame($a->id, $b->id);

        $this->service->revoke($a);
        $this->assertSame(EnrollmentStatus::Revoked, $a->fresh()->status);

        $this->service->grant($user, $course);
        $this->assertSame(EnrollmentStatus::Active, $a->fresh()->status);
    }

    public function test_rejecting_a_payment_fails_it_and_the_order_when_nothing_else_is_open(): void
    {
        $admin = User::factory()->admin()->create();
        [$order, $payment] = $this->orderWithPayment([], ['status' => PaymentStatus::Review]);

        $this->service->rejectPayment($payment, $admin, 'TrxID not found');

        $this->assertSame(PaymentStatus::Failed, $payment->status);
        $this->assertSame('TrxID not found', $payment->failure_reason);
        $this->assertSame(OrderStatus::Failed, $order->fresh()->status);
        $this->assertSame(0, Enrollment::count());
    }

    public function test_rejecting_a_successful_payment_does_nothing(): void
    {
        [$order, $payment] = $this->orderWithPayment();
        $this->service->fulfilOrder($order, $payment);

        $this->service->rejectPayment($payment);

        $this->assertSame(PaymentStatus::Success, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_database_refuses_duplicate_gateway_transaction_ids_and_one_enrollment_per_user_course(): void
    {
        [$order] = $this->orderWithPayment([], ['transaction_id' => 'ABC123']);

        try {
            Payment::factory()->create(['order_id' => $order->id, 'transaction_id' => 'ABC123']);
            $this->fail('Duplicate (gateway, transaction_id) must be rejected');
        } catch (QueryException) {
            $this->assertTrue(true);
        }

        // Empty strings normalise to NULL, so they never collide.
        Payment::factory()->create(['order_id' => $order->id, 'transaction_id' => '']);
        Payment::factory()->create(['order_id' => $order->id, 'transaction_id' => '']);

        $enrollment = Enrollment::factory()->create();
        $this->expectException(QueryException::class);
        Enrollment::factory()->create(['user_id' => $enrollment->user_id, 'course_id' => $enrollment->course_id]);
    }
}
