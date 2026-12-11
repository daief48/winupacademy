<?php

namespace Database\Factories;

use App\Models\AnswerOption;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AnswerOption> */
class AnswerOptionFactory extends Factory
{
    public function definition(): array
    {
        return ['question_id' => Question::factory(), 'text' => fake()->words(3, true), 'is_correct' => false, 'sort' => 0];
    }

    public function correct(): static
    {
        return $this->state(['is_correct' => true]);
    }
}
