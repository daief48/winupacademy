<?php

namespace Database\Factories;

use App\Enums\QuizAccess;
use App\Enums\QuizType;
use App\Models\Course;
use App\Models\Quiz;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Quiz> */
class QuizFactory extends Factory
{
    public function definition(): array
    {
        $title = ucwords(fake()->unique()->words(3, true));

        return [
            'course_id' => Course::factory(),
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(4)),
            'title' => $title,
            'description' => fake()->sentence(),
            'type' => QuizType::Practice,
            'access' => QuizAccess::Premium,
            'pass_mark' => 50,
            'negative_mark' => 0,
            'is_published' => true,
        ];
    }

    public function free(): static
    {
        return $this->state(['access' => QuizAccess::Free]);
    }

    public function premium(): static
    {
        return $this->state(['access' => QuizAccess::Premium]);
    }

    public function mock(int $minutes = 30, float $negative = 0.25): static
    {
        return $this->state(['type' => QuizType::Mock, 'duration_minutes' => $minutes, 'negative_mark' => $negative]);
    }

    public function unpublished(): static
    {
        return $this->state(['is_published' => false]);
    }
}
