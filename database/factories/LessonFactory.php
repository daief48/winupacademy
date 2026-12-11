<?php

namespace Database\Factories;

use App\Models\Lesson;
use App\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Lesson> */
class LessonFactory extends Factory
{
    public function definition(): array
    {
        return [
            'module_id' => Module::factory(),
            'title' => fake()->sentence(4),
            'summary' => fake()->sentence(),
            'content' => fake()->paragraph(),
            'duration_minutes' => 20,
            'is_preview' => false,
            'sort' => 0,
        ];
    }

    public function preview(): static
    {
        return $this->state(['is_preview' => true]);
    }
}
