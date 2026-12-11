<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Course> */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        $title = ucwords(fake()->unique()->words(3, true));

        return [
            'slug' => Str::slug($title),
            'title' => $title,
            'subtitle' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'price' => 5000,
            'discount_price' => null,
            'discount_ends_at' => null,
            'outcomes' => [fake()->sentence()],
            'benefits' => [fake()->sentence()],
            'is_published' => true,
        ];
    }

    public function discounted(float $price = 2500): static
    {
        return $this->state(['discount_price' => $price]);
    }

    public function unpublished(): static
    {
        return $this->state(['is_published' => false]);
    }
}
