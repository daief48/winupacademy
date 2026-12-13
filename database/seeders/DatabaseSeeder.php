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
        // Production: only the real site settings. Everything below is demo/placeholder data (the demo WINUP10
        // coupon, sample course/curriculum/quizzes, FAQs, demo accounts) and is skipped outside local/testing;
        // create the real course, quizzes and coupons in the admin panel.
        $this->call(SettingsSeeder::class);

        if (app()->environment('local', 'testing')) {
            $this->call([
                CourseSeeder::class,
                QuizSeeder::class,
                SampleCatalogSeeder::class,
                CouponSeeder::class,
                ContentSeeder::class,
                DemoUserSeeder::class,
            ]);
        }
    }
}
