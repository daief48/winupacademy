<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Course;
use App\Models\User;
use App\Services\EnrollmentService;
use Illuminate\Database\Seeder;

/** Local/testing only (see DatabaseSeeder). Password for all demo accounts: "password". */
class DemoUserSeeder extends Seeder
{
    public function run(EnrollmentService $enrollments): void
    {
        $accounts = [
            ['admin@winupacademy.test', 'Demo Admin', UserRole::Admin],
            ['student@winupacademy.test', 'Demo Student', UserRole::Student],
            ['premium@winupacademy.test', 'Demo Premium Student', UserRole::Student],
        ];

        foreach ($accounts as [$email, $name, $role]) {
            $user = User::where('email', $email)->first() ?? new User(['email' => $email]);
            $user->forceFill([
                'name' => $name,
                'password' => 'password',
                'role' => $role,
                'is_active' => true,
                'email_verified_at' => now(),
            ])->save();
        }

        $course = Course::where('slug', CourseSeeder::SLUG)->first();
        if ($course) {
            $enrollments->grant(User::where('email', 'premium@winupacademy.test')->first(), $course);
        }
    }
}
