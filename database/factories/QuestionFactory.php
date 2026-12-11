<?php

namespace Database\Factories;

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Question> */
class QuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'quiz_id' => Quiz::factory(),
            'type' => QuestionType::Single,
            'text' => fake()->sentence().'?',
            'explanation' => fake()->sentence(),
            'marks' => 1,
            'topic' => 'General',
            'is_active' => true,
        ];
    }

    public function multiple(): static
    {
        return $this->state(['type' => QuestionType::Multiple]);
    }

    public function trueFalse(): static
    {
        return $this->state(['type' => QuestionType::TrueFalse]);
    }

    /** Adds options matching the type; the first one (first two for multiple) is correct. */
    public function withOptions(): static
    {
        return $this->afterCreating(function (Question $question) {
            [$texts, $correct] = match ($question->type) {
                QuestionType::TrueFalse => [['True', 'False'], 1],
                QuestionType::Multiple => [['A', 'B', 'C', 'D'], 2],
                default => [['A', 'B', 'C', 'D'], 1],
            };

            foreach ($texts as $i => $text) {
                $question->options()->create(['text' => $text, 'is_correct' => $i < $correct, 'sort' => $i]);
            }
        });
    }
}
