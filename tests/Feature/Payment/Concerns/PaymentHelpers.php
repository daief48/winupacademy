<?php

namespace Tests\Feature\Payment\Concerns;

use App\Enums\PaymentGateway;
use App\Models\Course;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Services\AccessService;

trait PaymentHelpers
{
    protected User $buyer;

    protected Course $course;

    protected function setUpBuyer(float $price = 2500): void
    {
        $this->buyer = User::factory()->create();
        $this->course = Course::factory()->create(['price' => $price]);
    }

    protected function order(array $attrs = []): Order
    {
        return Order::factory()->create($attrs + [
            'user_id' => $this->buyer->id, 'course_id' => $this->course->id,
            'subtotal' => $this->course->price, 'total' => $this->course->price,
        ]);
    }

    protected function payment(Order $order, PaymentGateway $gateway, array $attrs = []): Payment
    {
        return Payment::factory()->create($attrs + [
            'order_id' => $order->id, 'gateway' => $gateway, 'transaction_id' => null,
            'amount' => $order->total,
        ]);
    }

    protected function premium(?User $user = null): bool
    {
        return app(AccessService::class)->hasPremium($user ?? $this->buyer, $this->course->fresh());
    }

    protected function configureBkash(): void
    {
        config(['payment.bkash' => [
            'base_url' => 'https://bkash.test/v1', 'app_key' => 'k', 'app_secret' => 's', 'username' => 'u', 'password' => 'p',
        ]]);
    }

    protected function configureSsl(): void
    {
        config(['payment.sslcommerz' => ['store_id' => 'store1', 'store_password' => 'pw', 'sandbox' => true]]);
    }

    protected function manualNumbers(): void
    {
        Setting::set('payment.manual.bkash_number', '01711111111');
        Setting::set('payment.manual.nagad_number', '01822222222');
    }
}
