<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Course;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'course_id' => Course::factory(),
            'subtotal' => 5000,
            'discount' => 0,
            'total' => 5000,
            'currency' => 'BDT',
            'status' => OrderStatus::Pending,
        ];
    }

    /** Only sets the status; use EnrollmentService::fulfilOrder() when you need the side effects. */
    public function paid(): static
    {
        return $this->state(['status' => OrderStatus::Paid, 'paid_at' => now()]);
    }
}
