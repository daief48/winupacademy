<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Idempotent: safe to re-run; existing rows (and admin edits) are not overwritten.
 *
 * REAL business data (from winupacademy.com): SettingsSeeder (brand, contact, stats, partners, offer text,
 * instructor) and the course title/description in CourseSeeder.
 * DEMO/PLACEHOLDER data: course price, curriculum, quizzes and questions, coupon, FAQs, testimonials, demo accounts.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SettingsSeeder::class,
            CourseSeeder::class,
            QuizSeeder::class,
            CouponSeeder::class,
            ContentSeeder::class,
        ]);

        if (app()->environment('local', 'testing')) {
            $this->call(DemoUserSeeder::class);
        }
    }
}
