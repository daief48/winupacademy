<?php

namespace Database\Factories;

use App\Models\Question;
use App\Models\QuizAttempt;
use App\Models\QuizResponse;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<QuizResponse> */
class QuizResponseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'quiz_attempt_id' => QuizAttempt::factory(),
            'question_id' => Question::factory(),
            'selected_option_ids' => [],
        ];
    }
}
