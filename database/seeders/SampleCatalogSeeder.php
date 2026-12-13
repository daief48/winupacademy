<?php

namespace Database\Seeders;

use App\Enums\QuestionType;
use App\Enums\QuizAccess;
use App\Enums\QuizType;
use App\Models\Course;
use App\Models\Quiz;
use Illuminate\Database\Seeder;

/**
 * Extra DEMO courses and quizzes, so the catalogue is not a single course while testing.
 * Idempotent (keyed by slug) and demo-only. Content is generic, widely accepted workplace
 * knowledge — review and replace before relying on it. See CourseSeeder / QuizSeeder for the
 * primary CBT&A Level 4 course.
 */
class SampleCatalogSeeder extends Seeder
{
    use \Database\Seeders\Concerns\DemoDataOnly;

    public function run(): void
    {
        if (! $this->demoAllowed()) {
            return;
        }

        $this->seedCatalog();
    }

    /**
     * Seed the demo catalogue regardless of environment. run() calls this only in
     * local/testing; public/setup.php?catalog=1 calls it directly so the live site
     * can be populated on request. Idempotent (keyed by slug), so it is safe to re-run.
     */
    public function seedCatalog(): void
    {
        $sortBase = Course::max('id') ?? 0;

        foreach ($this->catalog() as $c) {
            $course = Course::firstOrCreate(['slug' => $c['slug']], [
                'title' => $c['title'],
                'subtitle' => $c['subtitle'],
                'description' => $c['description'],
                'duration_label' => $c['duration_label'] ?? null,
                'price' => $c['price'],
                'discount_price' => $c['discount_price'],
                'discount_ends_at' => null,
                'outcomes' => $c['outcomes'],
                'benefits' => $c['benefits'],
                'is_published' => true,
            ]);

            if ($course->modules()->exists()) {
                continue;
            }

            $modules = [];
            foreach ($c['modules'] as $i => $m) {
                $module = $course->modules()->create(['title' => $m['title'], 'description' => $m['description'], 'sort' => $i + 1]);
                foreach ($m['lessons'] as $j => [$title, $summary, $minutes, $preview]) {
                    $module->lessons()->create([
                        'title' => $title,
                        'summary' => $summary,
                        'content' => "## {$title}\n\n{$summary}\n\n*Demo lesson text. Replace with the real lesson content in the admin panel.*",
                        'duration_minutes' => $minutes,
                        'is_preview' => $preview,
                        'sort' => $j + 1,
                    ]);
                }
                $modules[] = $module;
            }

            foreach ($c['quizzes'] as $sort => $q) {
                $quiz = Quiz::firstOrCreate(['slug' => $q['slug']], [
                    'course_id' => $course->id,
                    'module_id' => $q['module'] === null ? null : $modules[$q['module']]->id,
                    'title' => $q['title'],
                    'description' => $q['description'],
                    'type' => QuizType::from($q['type']),
                    'access' => QuizAccess::from($q['access']),
                    'duration_minutes' => $q['type'] === 'mock' ? 20 : null,
                    'pass_mark' => 60,
                    'negative_mark' => $q['type'] === 'mock' ? 0.25 : 0,
                    'randomize_questions' => true,
                    'randomize_options' => true,
                    'max_attempts' => null,
                    'question_limit' => null,
                    'leaderboard_enabled' => $q['access'] === 'premium',
                    'is_published' => true,
                    'sort' => $sort + 1,
                ]);

                if ($quiz->questions()->withTrashed()->exists()) {
                    continue;
                }

                foreach ($q['questions'] as $n => $question) {
                    $row = $quiz->questions()->create([
                        'type' => $question['type'],
                        'text' => $question['text'],
                        'explanation' => $question['explanation'],
                        'marks' => 1,
                        'topic' => $question['topic'],
                        'is_active' => true,
                        'sort' => $n + 1,
                    ]);

                    $options = $question['options'];
                    if ($question['type'] !== QuestionType::TrueFalse) {
                        usort($options, fn ($a, $b) => md5($question['text'].$a[0]) <=> md5($question['text'].$b[0]));
                    }
                    foreach ($options as $k => [$text, $correct]) {
                        $row->options()->create(['text' => $text, 'is_correct' => $correct, 'sort' => $k + 1]);
                    }
                }
            }
        }
    }

    /** Single-choice: one correct answer plus distractors. */
    private function s(string $text, string $correct, array $wrong, string $explanation, string $topic): array
    {
        $options = [[$correct, true]];
        foreach ($wrong as $w) {
            $options[] = [$w, false];
        }

        return ['type' => QuestionType::Single, 'text' => $text, 'options' => $options, 'explanation' => $explanation, 'topic' => $topic];
    }

    /** Multiple-choice (select all that apply): scored all-or-nothing by the quiz engine. */
    private function m(string $text, array $correct, array $wrong, string $explanation, string $topic): array
    {
        $options = array_merge(array_map(fn ($c) => [$c, true], $correct), array_map(fn ($w) => [$w, false], $wrong));

        return ['type' => QuestionType::Multiple, 'text' => $text.' (Select all that apply.)', 'options' => $options, 'explanation' => $explanation, 'topic' => $topic];
    }

    private function tf(string $text, bool $answer, string $explanation, string $topic): array
    {
        return ['type' => QuestionType::TrueFalse, 'text' => $text, 'options' => [['True', $answer], ['False', ! $answer]], 'explanation' => $explanation, 'topic' => $topic];
    }

    /** @return list<array<string, mixed>> */
    private function catalog(): array
    {
        return [
            // ----------------------------------------------------------------
            [
                'slug' => 'osh-essentials',
                'duration_label' => '1 month',
                'title' => 'Occupational Health & Safety Essentials',
                'subtitle' => 'Stay safe and keep others safe at work',
                'description' => 'A practical introduction to workplace health and safety: spotting hazards, controlling risk, using protective equipment and responding to emergencies. Suitable for workers, supervisors and trainers in any industry.',
                'price' => 3000,
                'discount_price' => 1500,
                'outcomes' => [
                    'Tell the difference between a hazard and a risk',
                    'Apply the hierarchy of controls to reduce risk',
                    'Choose and use personal protective equipment correctly',
                    'Respond appropriately to common workplace emergencies',
                ],
                'benefits' => [
                    'Short, practical lessons with real workplace examples',
                    'Checklists you can use on the job',
                    'Practice quiz with explanations',
                    'Progress tracking',
                ],
                'modules' => [
                    ['title' => 'Safety Foundations', 'description' => 'The basics of workplace health and safety.', 'lessons' => [
                        ['What is occupational health and safety?', 'Protecting the health, safety and welfare of people at work.', 10, true],
                        ['Hazard versus risk', 'A hazard can cause harm; risk is the chance and severity of that harm.', 12, true],
                        ['Everyone\'s responsibilities', 'Duties of employers, supervisors and workers.', 12, false],
                    ]],
                    ['title' => 'Controlling Hazards & PPE', 'description' => 'Reducing risk at the source and protecting workers.', 'lessons' => [
                        ['The hierarchy of controls', 'Eliminate, substitute, engineering, administrative, then PPE.', 14, false],
                        ['Personal protective equipment', 'Selecting, fitting, using and maintaining PPE.', 14, false],
                        ['Safe manual handling', 'Lifting and moving loads without injury.', 12, false],
                    ]],
                    ['title' => 'Emergency Preparedness', 'description' => 'Being ready for fire, injury and other emergencies.', 'lessons' => [
                        ['Fire safety basics', 'Prevention, the fire triangle and evacuation.', 12, false],
                        ['First aid awareness', 'Recognising an emergency and getting help.', 10, false],
                        ['Reporting incidents and near misses', 'Why and how to report before harm happens.', 10, false],
                    ]],
                ],
                'quizzes' => [
                    ['slug' => 'osh-essentials-quiz', 'title' => 'OSH Essentials', 'description' => 'Hazards, risk and workplace safety responsibilities.', 'access' => 'free', 'type' => 'practice', 'module' => 0, 'questions' => [
                        $this->s('What is the difference between a hazard and a risk?', 'A hazard is something that can cause harm; risk is the chance and severity of that harm', ['They mean exactly the same thing', 'A hazard only applies to machinery', 'Risk is always zero if a hazard exists'], 'A hazard is the source of potential harm; risk describes how likely and how serious the harm could be.', 'Hazard and risk'),
                        $this->s('In the hierarchy of controls, which option is the MOST effective?', 'Eliminating the hazard', ['Wearing PPE', 'Putting up a warning sign', 'Writing a procedure'], 'Elimination removes the hazard entirely; PPE is the last line of defence.', 'Hierarchy of controls'),
                        $this->s('In the hierarchy of controls, which option is generally the LEAST effective?', 'Personal protective equipment (PPE)', ['Elimination', 'Substitution', 'Engineering controls'], 'PPE depends on correct use and does not remove the hazard, so it is used last.', 'Hierarchy of controls'),
                        $this->tf('Workers also have a responsibility to follow safety rules and report hazards.', true, 'Safety is a shared duty; workers must take reasonable care and report hazards.', 'Responsibilities'),
                        $this->m('Which of these are examples of personal protective equipment?', ['Safety helmet', 'Safety gloves', 'Ear protection'], ['A payroll slip'], 'PPE includes helmets, gloves, eye and ear protection, and safety footwear.', 'PPE'),
                        $this->s('What should you do first when you see an unsafe condition at work?', 'Make it safe if you can, and report it', ['Ignore it', 'Wait for an accident to happen', 'Hide it from the supervisor'], 'Reporting hazards early prevents incidents.', 'Responsibilities'),
                        $this->tf('A near miss does not need to be reported because no one was hurt.', false, 'Near misses are warnings; reporting them helps prevent future harm.', 'Reporting'),
                        $this->s('Which three elements make up the fire triangle?', 'Heat, fuel and oxygen', ['Water, sand and foam', 'Smoke, light and sound', 'Metal, wood and plastic'], 'Fire needs heat, fuel and oxygen; removing any one stops the fire.', 'Fire safety'),
                    ]],
                    ['slug' => 'osh-ppe-quiz', 'title' => 'Hazard Control & PPE', 'description' => 'Controlling hazards and using protective equipment.', 'access' => 'premium', 'type' => 'practice', 'module' => 1, 'questions' => [
                        $this->s('When should PPE be relied on to control a hazard?', 'When higher-level controls cannot fully remove the risk', ['Always, before trying anything else', 'Only after an accident', 'Never, PPE is not a control'], 'PPE supplements higher controls and is the last line of defence, not the first.', 'PPE'),
                        $this->tf('PPE should be inspected before use and maintained or replaced when damaged.', true, 'Damaged PPE may not protect the wearer, so it must be checked and maintained.', 'PPE'),
                        $this->s('Substituting a toxic solvent with a safer one is an example of which control?', 'Substitution', ['Elimination', 'Administrative control', 'PPE'], 'Substitution replaces the hazard with something less dangerous.', 'Hierarchy of controls'),
                        $this->s('Which is an example of an engineering control?', 'Installing a machine guard', ['Training workers', 'Wearing gloves', 'Posting a sign'], 'Engineering controls isolate people from the hazard, e.g. guards or ventilation.', 'Hierarchy of controls'),
                        $this->m('Which are good manual-handling practices?', ['Keep the load close to your body', 'Bend your knees, not your back', 'Get help for heavy or awkward loads'], ['Twist your back while lifting a heavy box'], 'Safe lifting keeps the load close, uses the legs, and avoids twisting.', 'Manual handling'),
                        $this->tf('Administrative controls, such as job rotation and procedures, reduce exposure but do not remove the hazard.', true, 'They manage how work is done rather than removing the hazard itself.', 'Hierarchy of controls'),
                        $this->s('A sign reading "Danger: High Voltage" is an example of which control?', 'Administrative control (warning)', ['Elimination', 'Engineering control', 'Substitution'], 'Warnings and signs are administrative controls.', 'Hierarchy of controls'),
                    ]],
                ],
            ],

            // ----------------------------------------------------------------
            [
                'slug' => 'digital-skills-workplace',
                'duration_label' => '6 weeks',
                'title' => 'Digital Skills for the Workplace',
                'subtitle' => 'Everyday computer skills for modern jobs',
                'description' => 'Build the everyday digital skills employers expect: using a computer and the internet confidently, creating documents and spreadsheets, sending professional email and staying safe online.',
                'price' => 3500,
                'discount_price' => 2000,
                'outcomes' => [
                    'Use a computer, files and the internet with confidence',
                    'Create and format documents and simple spreadsheets',
                    'Write clear, professional email',
                    'Recognise and avoid common online scams',
                ],
                'benefits' => [
                    'Beginner-friendly, step-by-step lessons',
                    'Practical tasks you can try as you learn',
                    'Practice quizzes with explanations',
                    'Progress tracking',
                ],
                'modules' => [
                    ['title' => 'Computer & Internet Basics', 'description' => 'Getting comfortable with the computer and the web.', 'lessons' => [
                        ['Parts of a computer', 'Hardware, software, input and output in plain language.', 10, true],
                        ['Files and folders', 'Saving, organising and finding your work.', 12, true],
                        ['Using a web browser', 'Searching, tabs and trustworthy websites.', 12, false],
                    ]],
                    ['title' => 'Documents & Spreadsheets', 'description' => 'Creating everyday office documents.', 'lessons' => [
                        ['Word processing basics', 'Typing, formatting and saving a document.', 14, false],
                        ['Spreadsheet basics', 'Cells, rows, columns and simple sums.', 16, false],
                        ['Printing and sharing', 'Exporting to PDF and sharing files.', 10, false],
                    ]],
                    ['title' => 'Email & Online Safety', 'description' => 'Communicating and staying safe online.', 'lessons' => [
                        ['Writing professional email', 'Subject lines, tone and attachments.', 12, false],
                        ['Strong passwords', 'Making and protecting good passwords.', 10, false],
                        ['Spotting scams and phishing', 'Recognising fake messages and links.', 12, false],
                    ]],
                ],
                'quizzes' => [
                    ['slug' => 'digital-skills-basics-quiz', 'title' => 'Computer & Internet Basics', 'description' => 'Computers, files and using the web.', 'access' => 'free', 'type' => 'practice', 'module' => 0, 'questions' => [
                        $this->s('Which of these is an example of computer hardware?', 'The keyboard', ['A web browser', 'An email message', 'A spreadsheet file'], 'Hardware is the physical parts of a computer; software and files are not hardware.', 'Computer basics'),
                        $this->s('What is "software"?', 'Programs and apps that tell the computer what to do', ['The screen and keyboard', 'The electricity supply', 'The desk the computer sits on'], 'Software is the set of programs that run on the hardware.', 'Computer basics'),
                        $this->s('What is the best reason to organise your work into folders?', 'So files are easy to find later', ['To use more storage space', 'To slow the computer down', 'To hide files from yourself'], 'Folders group related files so you can find them quickly.', 'Files and folders'),
                        $this->tf('A file name and its folder location help you find a document again.', true, 'Clear names and folders make files easy to locate.', 'Files and folders'),
                        $this->s('In a web address, what does the padlock icon next to "https" usually indicate?', 'The connection to the site is encrypted', ['The site is free of charge', 'The website is owned by the government', 'The page will never change'], 'HTTPS with a padlock means the connection is encrypted; it is not a guarantee the site is trustworthy.', 'Internet'),
                        $this->m('Which habits help you search the web effectively?', ['Use specific keywords', 'Check more than one source', 'Look at the website address'], ['Believe the first result without checking'], 'Good searching uses clear keywords and checks the source.', 'Internet'),
                        $this->tf('Everything written on the internet is always true.', false, 'Information online varies in quality; always check the source.', 'Internet'),
                    ]],
                    ['slug' => 'digital-skills-safety-quiz', 'title' => 'Email & Online Safety', 'description' => 'Professional email, passwords and avoiding scams.', 'access' => 'premium', 'type' => 'practice', 'module' => 2, 'questions' => [
                        $this->s('What makes a strong password?', 'A long mix of letters, numbers and symbols that is hard to guess', ['Your name and year of birth', 'The word "password"', '1234'], 'Length and variety make passwords hard to guess or crack.', 'Passwords'),
                        $this->tf('Using the same password for every account is a safe practice.', false, 'If one account is breached, all of them are at risk. Use different passwords.', 'Passwords'),
                        $this->s('An email asks you to "confirm your bank password by clicking this link." What should you do?', 'Do not click; it is likely a phishing scam', ['Click immediately and enter your password', 'Reply with your password', 'Forward it to all your colleagues'], 'Legitimate organisations do not ask for passwords by email; this is phishing.', 'Online safety'),
                        $this->m('Which are signs of a phishing email?', ['Urgent threats or pressure to act fast', 'A sender address that looks slightly wrong', 'Links that do not match the real website'], ['A clear, expected message from a colleague you know'], 'Phishing often uses urgency, fake senders and misleading links.', 'Online safety'),
                        $this->s('What is a good subject line for a professional email?', 'Short and clear about the topic, e.g. "Meeting notes — 5 March"', ['Left blank', 'HELLO!!!!!', 'A full paragraph of text'], 'A clear subject helps the reader know what the email is about.', 'Email'),
                        $this->tf('You should check attachments and links from unknown senders before opening them.', true, 'Unexpected attachments and links can contain malware.', 'Online safety'),
                        $this->s('What does "CC" do when sending an email?', 'Sends a copy to additional people who can all see each other', ['Deletes the message', 'Hides the main recipient', 'Prints the email'], 'CC adds visible recipients; BCC hides them from each other.', 'Email'),
                    ]],
                ],
            ],

            // ----------------------------------------------------------------
            [
                'slug' => 'workplace-communication',
                'duration_label' => '1 month',
                'title' => 'Workplace Communication & Spoken English',
                'subtitle' => 'Communicate clearly and professionally at work',
                'description' => 'Improve how you speak, listen and behave at work. Covers the basics of clear communication, everyday spoken English for the workplace and professional etiquette for meetings, calls and teamwork.',
                'price' => 3000,
                'discount_price' => 1500,
                'outcomes' => [
                    'Communicate a message clearly and listen actively',
                    'Use common spoken-English phrases for work situations',
                    'Behave professionally in meetings and on calls',
                    'Give and receive feedback respectfully',
                ],
                'benefits' => [
                    'Everyday phrases you can use straight away',
                    'Role-play style examples',
                    'Practice quiz with explanations',
                    'Progress tracking',
                ],
                'modules' => [
                    ['title' => 'Communication Foundations', 'description' => 'How clear communication works.', 'lessons' => [
                        ['The communication process', 'Sender, message, channel, receiver and feedback.', 10, true],
                        ['Active listening', 'Paying attention, checking understanding and responding.', 12, true],
                        ['Verbal and non-verbal signals', 'Tone, body language and eye contact.', 12, false],
                    ]],
                    ['title' => 'Spoken English at Work', 'description' => 'Useful phrases for common work situations.', 'lessons' => [
                        ['Greetings and introductions', 'Meeting people and introducing yourself.', 10, false],
                        ['Asking for and giving information', 'Polite questions and clear answers.', 12, false],
                        ['Telephone and online calls', 'Starting, managing and ending a call politely.', 12, false],
                    ]],
                    ['title' => 'Professional Etiquette', 'description' => 'Behaving professionally with colleagues and customers.', 'lessons' => [
                        ['Meeting etiquette', 'Being prepared, on time and respectful.', 10, false],
                        ['Giving and receiving feedback', 'Being specific, respectful and open.', 12, false],
                        ['Working in a team', 'Cooperation, reliability and respect.', 10, false],
                    ]],
                ],
                'quizzes' => [
                    ['slug' => 'workplace-communication-quiz', 'title' => 'Workplace Communication', 'description' => 'Clear communication, active listening and etiquette.', 'access' => 'free', 'type' => 'practice', 'module' => 0, 'questions' => [
                        $this->s('What is "active listening"?', 'Fully paying attention and checking that you understood correctly', ['Talking more than the other person', 'Thinking about your reply while ignoring the speaker', 'Interrupting to finish their sentences'], 'Active listening means focusing, understanding and responding to the speaker.', 'Listening'),
                        $this->s('Which is an example of non-verbal communication?', 'Making eye contact and nodding', ['Sending a long email', 'Reading a report aloud', 'Writing a memo'], 'Non-verbal communication includes body language, eye contact and tone.', 'Communication basics'),
                        $this->s('A polite way to ask someone to repeat something is:', '"Sorry, could you say that again, please?"', ['"What? Say it again."', '"You are not clear."', 'Staying silent and guessing'], 'Polite clarifying questions keep communication respectful and clear.', 'Spoken English'),
                        $this->tf('Giving clear feedback means focusing on the behaviour or work, not attacking the person.', true, 'Constructive feedback is specific and respectful, aimed at the work.', 'Feedback'),
                        $this->m('Which help you communicate clearly in a meeting?', ['Speaking clearly and to the point', 'Listening to others without interrupting', 'Being prepared'], ['Checking your phone the whole time'], 'Clear speaking, active listening and preparation support good meetings.', 'Etiquette'),
                        $this->s('A professional way to start a phone call at work is:', '"Good morning, this is Ayesha from Winup Academy. How can I help you?"', ['"Who is this?"', '"What do you want?"', 'Saying nothing and waiting'], 'A polite greeting and identifying yourself start a call professionally.', 'Spoken English'),
                        $this->tf('Arriving on time and prepared is part of good meeting etiquette.', true, 'Punctuality and preparation show respect for others\' time.', 'Etiquette'),
                    ]],
                ],
            ],
        ];
    }
}
