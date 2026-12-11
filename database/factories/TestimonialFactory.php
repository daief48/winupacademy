<?php

namespace Database\Factories;

use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Testimonial> */
class TestimonialFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => 'Sample student', 'quote' => 'This is sample text.', 'rating' => 5, 'is_sample' => true, 'is_published' => true];
    }
}
