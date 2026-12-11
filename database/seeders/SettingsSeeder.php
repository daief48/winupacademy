<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\AccessService;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $local = app()->environment('local', 'testing');

        $settings = [
            // ---- REAL (current winupacademy.com) ----
            'site.name' => 'Winup Academy',
            'site.tagline' => 'Learn. Certify. Grow.',
            'contact.address' => 'Khamar More, College Road, Rangpur',
            'contact.phone' => '+8801752218153',
            'contact.email' => 'winupacademy@gmail.com',
            'social.facebook' => 'http://facebook.com/tanbirhossainbd',
            'stats.students' => '500+',
            'stats.graduates' => '375',
            'stats.years' => '12+',
            'offer.enabled' => true,
            'offer.text' => '50% off for first 100 students',
            'instructor.name' => 'Md. Tanbir Hossain',
            'instructor.title' => 'Certified CBT&A Level 4 Trainer & Assessor',
            'instructor.bio' => 'Specialises in competency-based training, assessment and TVET capacity development.',
            'instructor.photo' => 'images/brand/instructor-tanbir.png',
            'partners' => [
                ['name' => 'NSDA', 'logo' => 'images/partners/nsda.png'],
                ['name' => 'BTEB', 'logo' => 'images/partners/bteb.png'],
                ['name' => 'SICIP', 'logo' => 'images/partners/sicip.png'],
                ['name' => 'ASSET', 'logo' => 'images/partners/asset.png'],
            ],

            // ---- Landing copy (editable in admin; descriptive, makes no outcome guarantees) ----
            'hero.title' => 'CBT&A Level 4: Competency-Based Training & Assessment',
            'hero.subtitle' => 'Prepare to train and assess against national TVET standards, with guided lessons and practice quizzes.',
            'hero.cta_text' => 'View the course',
            'about.title' => 'About Winup Academy',
            'about.body' => 'Winup Academy prepares trainers and assessors for competency-based training and assessment aligned with NSDA and national TVET standards.',

            // ---- Free access limits (used by AccessService) ----
            'quiz.guest_attempts_per_quiz' => AccessService::DEFAULT_GUEST_ATTEMPTS_PER_QUIZ,
            'quiz.guest_quiz_limit' => AccessService::DEFAULT_GUEST_QUIZ_LIMIT,
            'quiz.free_user_attempts_per_quiz' => AccessService::DEFAULT_FREE_USER_ATTEMPTS_PER_QUIZ,

            // ---- Manual payment (Send Money + TrxID). NEVER the public contact phone. Empty until the owner sets them. ----
            'payment.manual.bkash_number' => $local ? '01XXXXXXXXX' : '',
            'payment.manual.nagad_number' => $local ? '01XXXXXXXXX' : '',
            'payment.manual.instructions' => 'Send the exact order total using Send Money, then enter the sender number and the TrxID. Access is activated after our team verifies the payment.',
        ];

        foreach ($settings as $key => $value) {
            if (! Setting::query()->whereKey($key)->exists()) {
                Setting::set($key, $value);
            }
        }
    }
}
