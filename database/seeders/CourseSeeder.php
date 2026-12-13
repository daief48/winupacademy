<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    use \Database\Seeders\Concerns\DemoDataOnly;

    public const SLUG = 'cbta-level-4';

    public function run(): void
    {
        if (! $this->demoAllowed()) {
            return;
        }

        // Title/description are REAL; price, discount, outcomes, benefits and the curriculum are DEMO placeholders.
        $course = Course::firstOrCreate(['slug' => self::SLUG], [
            'title' => 'CBT&A Level 4',
            'subtitle' => 'Competency-Based Training & Assessment',
            'description' => 'CBT&A Level 4 (Competency-Based Training & Assessment) prepares trainers and assessors to plan and deliver competency-based training and to assess learners against competency standards, in line with NSDA and national TVET standards.',
            'duration_label' => '2 months', // DEMO: editable in admin
            'price' => 5000,          // DEMO: editable in admin
            'discount_price' => 2500, // DEMO: matches the "50% off for first 100 students" offer
            'discount_ends_at' => null,
            'outcomes' => [ // DEMO
                'Explain the principles of competency-based training and assessment',
                'Read and interpret units of competency',
                'Plan and deliver competency-based training sessions',
                'Plan, conduct and record competency assessments',
            ],
            'benefits' => [ // DEMO
                'Structured lessons aligned to the CBT&A curriculum',
                'Practice quizzes with explanations',
                'Timed mock test with negative marking',
                'Progress tracking and quiz history',
            ],
            'is_published' => true,
        ]);

        if ($course->modules()->exists()) {
            return;
        }

        // DEMO curriculum: typical CBT&A Level 4 topics, to be replaced by the real course outline.
        $curriculum = [
            ['Foundations of CBT&A', 'What competency-based training and assessment is and how it differs from traditional approaches.', [
                ['What is competency?', 'Competency is the ability to apply knowledge, skills and attitudes to perform to the standard required in the workplace.', 12, true],
                ['Competency-based vs traditional training', 'Time-based and content-based training compared with outcome-based training.', 15, true],
                ['Roles of the trainer and the assessor', 'How the two roles differ and where they work together.', 14, false],
                ['The TVET system in Bangladesh', 'A short overview of the national TVET environment and the role of NSDA.', 18, false],
            ]],
            ['Understanding Competency Standards', 'Reading and using units of competency.', [
                ['Structure of a unit of competency', 'Unit title, descriptor, elements, performance criteria, range statement and evidence guide.', 20, false],
                ['Elements and performance criteria', 'How outcomes are broken into elements and judged by performance criteria.', 18, false],
                ['Range statement and evidence guide', 'The context in which the unit applies and the evidence an assessor needs.', 16, false],
                ['Competency-based learning materials', 'How CBLMs are built from standards.', 15, false],
            ]],
            ['Planning Competency-Based Training', 'Analysing needs and designing sessions.', [
                ['Training needs analysis', 'Finding the gap between required and current skills.', 16, false],
                ['Writing measurable learning outcomes', 'Observable verbs and SMART outcomes.', 14, false],
                ['Adult learning principles', 'Relevance, experience and self-direction.', 14, false],
                ['Designing a session plan', 'Outcomes, activities, resources and checks for learning.', 22, false],
            ]],
            ['Delivering Training Sessions', 'Facilitation, demonstration and feedback.', [
                ['Facilitation skills', 'Communication, questioning and managing participation.', 16, false],
                ['Demonstrating a skill', 'Prepare, explain, demonstrate, practise, give feedback.', 18, false],
                ['Giving feedback', 'Specific, timely and constructive feedback.', 12, false],
                ['Supporting learners who need extra help', 'Breaking tasks down and adjusting delivery, not the standard.', 14, false],
            ]],
            ['Planning and Conducting Assessment', 'Principles, evidence and methods.', [
                ['Principles of assessment', 'Fairness, flexibility, validity and reliability.', 16, false],
                ['Rules of evidence', 'Valid, sufficient, authentic and current evidence.', 16, false],
                ['Assessment methods and tools', 'Observation, questioning, portfolios and third-party reports.', 20, false],
                ['Making and recording judgements', 'Competent / Not Yet Competent, feedback, appeals and records.', 18, false],
                ['Recognition of prior learning', 'Assessing existing skills against the standard.', 14, false],
            ]],
            ['Safety, Quality and Professional Practice', 'Workplace safety, quality assurance and ethics.', [
                ['Workplace health and safety in training', 'Hazards, risk and the hierarchy of controls.', 18, false],
                ['Validation and moderation', 'Keeping assessment decisions consistent.', 14, false],
                ['Records, confidentiality and ethics', 'What to record, how to protect it, and professional conduct.', 12, false],
                ['Continuous improvement', 'Using feedback and results to improve training and assessment.', 12, false],
            ]],
        ];

        foreach ($curriculum as $i => [$title, $description, $lessons]) {
            $module = $course->modules()->create(['title' => $title, 'description' => $description, 'sort' => $i + 1]);

            foreach ($lessons as $j => [$lessonTitle, $summary, $minutes, $preview]) {
                $module->lessons()->create([
                    'title' => $lessonTitle,
                    'summary' => $summary,
                    'content' => "## {$lessonTitle}\n\n{$summary}\n\n*Demo lesson text. Replace with the real lesson content in the admin panel.*",
                    'duration_minutes' => $minutes,
                    'is_preview' => $preview,
                    'sort' => $j + 1,
                ]);
            }
        }
    }
}
