<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    use \Database\Seeders\Concerns\DemoDataOnly;

    public function run(): void
    {
        if (! $this->demoAllowed()) {
            return;
        }

        // DEMO FAQs: neutral wording, no guarantees about certification, exam results or jobs.
        $faqs = [
            ['What is CBT&A Level 4?', 'CBT&A stands for Competency-Based Training & Assessment. The Level 4 course prepares trainers and assessors to plan and deliver competency-based training and to assess learners against competency standards, in line with NSDA and national TVET standards.'],
            ['Who is this course for?', 'It is designed for people who train or assess learners in technical and vocational settings, or who want to prepare for that kind of role.'],
            ['Can I try the quizzes before I register?', 'Yes. A limited number of free quizzes can be taken without an account. Create a free account to save your progress and history.'],
            ['What do I get with Premium access?', 'Premium unlocks all course quizzes and mock tests, answer explanations and review, your full quiz history and analytics, and the course lessons.'],
            ['How do I pay?', 'Available payment methods are shown at checkout and may include bKash, Nagad and card or mobile banking through SSLCommerz, as well as manual bKash or Nagad Send Money with a transaction ID that our team verifies.'],
            ['How does scoring work in the quizzes?', 'Each question has marks. Some quizzes, such as the mock test, use negative marking, which deducts marks for a wrong answer; unanswered questions are not penalised. The rules are shown before you start.'],
            ['Does this course guarantee certification or a job?', 'No. Winup Academy provides training and practice material. Certification decisions are made by the relevant assessing body, and we cannot guarantee exam results or employment.'],
            ['How can I contact Winup Academy?', 'Use the contact details on our Contact page: our Rangpur address, phone number and email.'],
        ];
        foreach ($faqs as $i => [$question, $answer]) {
            Faq::firstOrCreate(['question' => $question], ['answer' => $answer, 'is_published' => true, 'sort' => $i + 1]);
        }

        // SAMPLE testimonials: clearly labelled; only published (and only shown) when APP_ENV=local.
        foreach (range(1, 3) as $i) {
            Testimonial::firstOrCreate(['name' => "Sample student {$i}"], [
                'role' => 'Sample role',
                'quote' => 'This is sample text for layout preview only. It is not a real student review.',
                'rating' => 5,
                'is_sample' => true,
                'is_published' => app()->environment('local'),
                'sort' => $i,
            ]);
        }
    }
}
