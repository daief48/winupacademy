<?php

namespace Database\Factories;

use App\Enums\AttemptStatus;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<QuizAttempt> */
class QuizAttemptFactory extends Factory
{
    public function definition(): array
    {
        return [
            'quiz_id' => Quiz::factory(),
            'user_id' => User::factory(),
            'status' => AttemptStatus::InProgress,
            'started_at' => now(),
        ];
    }

    public function guest(string $token): static
    {
        return $this->state(['user_id' => null, 'guest_token' => $token]);
    }

    public function submitted(float $percentage = 80): static
    {
        return $this->state([
            'status' => AttemptStatus::Submitted, 'submitted_at' => now(),
            'score' => $percentage / 10, 'max_score' => 10, 'percentage' => $percentage, 'passed' => $percentage >= 50,
        ]);
    }
}
