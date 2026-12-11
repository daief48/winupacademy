<?php

namespace Database\Factories;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Enrollment> */
class EnrollmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'course_id' => Course::factory(),
            'order_id' => null,
            'status' => EnrollmentStatus::Active,
            'enrolled_at' => now(),
        ];
    }

    public function revoked(): static
    {
        return $this->state(['status' => EnrollmentStatus::Revoked, 'revoked_at' => now()]);
    }
}
