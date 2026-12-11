<?php

namespace Database\Factories;

use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'gateway' => PaymentGateway::Sandbox,
            'status' => PaymentStatus::Initiated,
            'amount' => fn (array $attributes) => Order::find($attributes['order_id'])->total,
            'currency' => 'BDT',
            'transaction_id' => Str::upper(Str::random(10)),
        ];
    }

    public function manual(PaymentGateway $gateway = PaymentGateway::ManualBkash): static
    {
        return $this->state(['gateway' => $gateway, 'status' => PaymentStatus::Review, 'sender_number' => '01700000000']);
    }
}
