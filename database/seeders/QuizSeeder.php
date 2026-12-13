<?php

namespace Database\Seeders;

use App\Enums\QuestionType;
use App\Enums\QuizAccess;
use App\Enums\QuizType;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizBundle;
use Illuminate\Database\Seeder;

/**
 * DEMO quizzes and questions on CBT&A concepts. Written to be factually conservative (widely used
 * competency-based training and assessment terminology) but NOT an official NSDA/BTEB question bank:
 * review and replace with the official syllabus content before relying on it.
 */
class QuizSeeder extends Seeder
{
    use \Database\Seeders\Concerns\DemoDataOnly;

    public function run(): void
    {
        if (! $this->demoAllowed()) {
            return;
        }

        $course = Course::where('slug', CourseSeeder::SLUG)->firstOrFail();
        $modules = $course->modules()->get()->values();

        $defs = [
            ['cbta-fundamentals-quiz', 'CBT&A Fundamentals', 'Core ideas of competency-based training and assessment.', 'free', 'practice', 0, [], $this->fundamentals()],
            ['competency-standards-quiz', 'Understanding Competency Standards', 'Units of competency, elements, performance criteria and evidence guides.', 'free', 'practice', 1, [], $this->standards()],
            ['training-planning-quiz', 'Planning Competency-Based Training', 'Needs analysis, learning outcomes and session planning.', 'premium', 'practice', 2, ['price' => 300], $this->planning()],
            ['training-delivery-quiz', 'Delivering Training Sessions', 'Facilitation, demonstration, feedback and workshop safety.', 'premium', 'practice', 3, ['price' => 300], $this->delivery()],
            ['assessment-methods-quiz', 'Assessment Principles, Evidence and Methods', 'Principles of assessment, rules of evidence and assessment methods.', 'premium', 'practice', 4, ['leaderboard_enabled' => true, 'price' => 400], $this->assessment()],
            ['cbta-level-4-mock-test', 'CBT&A Level 4 Mock Test', 'A timed mock test across the whole course, with negative marking (0.25 per wrong answer). Unanswered questions score zero.', 'premium', 'mock', null, ['duration_minutes' => 30, 'negative_mark' => 0.25, 'pass_mark' => 60, 'max_attempts' => 3, 'leaderboard_enabled' => true, 'price' => 500], $this->mock()],
        ];

        foreach ($defs as $sort => [$slug, $title, $description, $access, $type, $moduleIndex, $extra, $questions]) {
            $quiz = Quiz::firstOrCreate(['slug' => $slug], array_merge([
                'course_id' => $course->id,
                'module_id' => $moduleIndex === null ? null : $modules[$moduleIndex]->id,
                'title' => $title,
                'description' => $description,
                'type' => QuizType::from($type),
                'access' => QuizAccess::from($access),
                'duration_minutes' => null,
                'pass_mark' => 60,
                'negative_mark' => 0,
                'randomize_questions' => true,
                'randomize_options' => true,
                'max_attempts' => null,
                'question_limit' => null,
                'leaderboard_enabled' => false,
                'is_published' => true,
                'sort' => $sort + 1,
            ], $extra));

            if ($quiz->questions()->withTrashed()->exists()) {
                continue;
            }

            foreach ($questions as $n => $q) {
                $question = $quiz->questions()->create([
                    'type' => $q['type'],
                    'text' => $q['text'],
                    'explanation' => $q['explanation'],
                    'marks' => 1,
                    'topic' => $q['topic'],
                    'is_active' => true,
                    'sort' => $n + 1,
                ]);

                // True/False keeps its fixed order; others get a stable pseudo-random stored order so the
                // correct answer is not always first. (Runtime shuffling is the quiz engine's job.)
                $options = $q['options'];
                if ($q['type'] !== QuestionType::TrueFalse) {
                    usort($options, fn ($a, $b) => md5($q['text'].$a[0]) <=> md5($q['text'].$b[0]));
                }
                foreach ($options as $k => [$text, $correct]) {
                    $question->options()->create(['text' => $text, 'is_correct' => $correct, 'sort' => $k + 1]);
                }
            }
        }

        // A demo package: three premium quizzes sold together for one price.
        $bundle = QuizBundle::firstOrCreate(['slug' => 'cbta-starter-pack'], [
            'title' => 'CBT&A Starter Pack',
            'description' => 'Three premium quizzes to kick-start your competency-based assessment prep.',
            'price' => 700,
            'is_published' => true,
            'sort' => 1,
        ]);
        $bundle->quizzes()->sync(
            Quiz::whereIn('slug', ['training-planning-quiz', 'training-delivery-quiz', 'assessment-methods-quiz'])->pluck('id')->all()
        );
    }

    /** Single choice: one correct answer plus distractors. */
    private function s(string $text, string $correct, array $wrong, string $explanation, string $topic): array
    {
        $options = [[$correct, true]];
        foreach ($wrong as $w) {
            $options[] = [$w, false];
        }

        return ['type' => QuestionType::Single, 'text' => $text, 'options' => $options, 'explanation' => $explanation, 'topic' => $topic];
    }

    /** Multiple choice (select all that apply): scored all-or-nothing by the quiz engine. */
    private function m(string $text, array $correct, array $wrong, string $explanation, string $topic): array
    {
        $options = array_merge(array_map(fn ($c) => [$c, true], $correct), array_map(fn ($w) => [$w, false], $wrong));

        return ['type' => QuestionType::Multiple, 'text' => $text.' (Select all that apply.)', 'options' => $options, 'explanation' => $explanation, 'topic' => $topic];
    }

    private function tf(string $text, bool $answer, string $explanation, string $topic): array
    {
        return ['type' => QuestionType::TrueFalse, 'text' => $text, 'options' => [['True', $answer], ['False', ! $answer]], 'explanation' => $explanation, 'topic' => $topic];
    }

    private function fundamentals(): array
    {
        $t = 'CBT&A basics';

        return [
            $this->s('In competency-based training and assessment, what does "competency" mean?', 'The ability to apply knowledge, skills and attitudes to perform to the standard required in the workplace', ['Passing a written exam with a minimum score', 'The number of years of experience a person has', 'Completing a fixed number of training hours'], 'Competency is demonstrated performance to the workplace standard, not time served or a single test score.', $t),
            $this->tf('In competency-based training, learners progress when they demonstrate competency, not only because a fixed period of time has passed.', true, 'Progress is outcome-based: it depends on demonstrating the standard.', $t),
            $this->s('What is the usual outcome of a competency-based assessment decision?', 'Competent or Not Yet Competent', ['A percentage mark out of 100', 'A rank among all learners', 'A letter grade from A to F'], 'Judgements are made against the standard, so the outcome is Competent or Not Yet Competent.', 'Assessment outcomes'),
            $this->m('Which of these are features of competency-based training?', ['Training is based on competency standards', 'Assessment is made against defined criteria', 'The emphasis is on what learners can do'], ['All learners must progress at exactly the same pace'], 'CBT is standard-based and outcome-focused, and allows learners to progress at different paces.', $t),
            $this->tf('In competency-based assessment, learners are compared with each other to decide who is competent.', false, 'Assessment is criterion-referenced: each learner is judged against the standard, not against other learners.', 'Assessment outcomes'),
            $this->s('What does "Not Yet Competent" mean?', 'The learner has not yet demonstrated the standard and needs further learning and reassessment', ['The learner can never achieve the competency', 'The learner must repeat the whole course immediately', 'The assessor made an error'], 'It signals that more training or practice is needed before reassessment; it is not a permanent failure.', 'Assessment outcomes'),
            $this->s('Which document sets out what a worker must be able to do in an occupation?', 'A competency standard', ['An attendance register', 'A training timetable', 'A fee invoice'], 'Competency standards describe the skills, knowledge and performance expected in the workplace.', 'Competency standards'),
            $this->m('Which of these are commonly described dimensions of competency?', ['Task skills', 'Contingency management skills', 'Job/role environment skills'], ['Marketing skills'], 'Competency is often described as task skills, task management, contingency management and job/role environment skills.', 'Dimensions of competency'),
            $this->tf('A learner who is judged Not Yet Competent can be reassessed after further training or practice.', true, 'Reassessment after additional learning is a normal part of the process.', 'Assessment outcomes'),
            $this->s('Why is competency-based training described as learner-centred?', 'Delivery can be adapted to learners\' needs and pace while the standard to be achieved stays the same', ['Learners choose their own standards', 'Trainers are not required', 'Assessment is optional'], 'The standard is fixed, but the learning path and support can be adapted.', $t),
            $this->tf('Competency standards are typically developed with input from industry so that training matches workplace needs.', true, 'Industry involvement keeps standards relevant to real work.', 'Competency standards'),
            $this->s('What is the purpose of Recognition of Prior Learning (RPL)?', 'To assess skills a person already has from work or life experience against the standard', ['To skip assessment completely', 'To replace training for every learner', 'To award bonus marks'], 'RPL recognises existing skills, but the person must still meet the standard through assessment.', 'RPL'),
        ];
    }

    private function standards(): array
    {
        $t = 'Competency standards';

        return [
            $this->s('A unit of competency describes:', 'One work function or task and the standard of performance required', ['An entire qualification', 'A trainer\'s salary scale', 'A classroom booking'], 'A unit describes a distinct work function; units combine to form qualifications.', $t),
            $this->s('What do performance criteria specify?', 'The standard against which performance of each element is judged', ['The cost of training', 'The training venue', 'The learner\'s age'], 'Performance criteria state what must be done and how well for each element.', $t),
            $this->s('In a unit of competency, what are "elements"?', 'The basic building blocks of the unit: the outcomes to be achieved', ['The tools in the workshop', 'Marketing slogans', 'Examination questions'], 'Each element describes an outcome; performance criteria are written under each element.', $t),
            $this->tf('Elements and performance criteria together describe what must be achieved and how well it must be done.', true, 'Elements give the outcome; performance criteria give the standard.', $t),
            $this->s('What does the range statement (range of variables) describe?', 'The contexts and conditions in which the unit applies', ['The learners\' names', 'The training fee', 'The examination date'], 'It clarifies the variables, contexts and conditions covered by the unit.', $t),
            $this->s('How does the evidence guide help an assessor?', 'It indicates the evidence needed and the context for assessing the unit', ['It replaces the performance criteria', 'It selects the trainees', 'It sets the training price'], 'The evidence guide supports consistent assessment decisions.', $t),
            $this->m('Which of these are normally found in a unit of competency?', ['A unit title and descriptor', 'Elements and performance criteria', 'Required knowledge and skills'], ['A learner\'s personal bank details'], 'Units have a title, descriptor, elements, performance criteria, required knowledge and skills, range and an evidence guide.', $t),
            $this->tf('Required knowledge and skills describe what a person must know and be able to do to perform the unit.', true, 'They underpin the performance described in the elements.', $t),
            $this->s('What are competency-based learning materials (CBLMs)?', 'Learning resources developed from competency standards to help learners achieve them', ['Financial reports', 'Legal contracts', 'Attendance sheets'], 'CBLMs translate standards into learning content, activities and self-checks.', 'CBLM'),
            $this->tf('A trainer may change the performance criteria of a national competency standard to suit a local class.', false, 'Trainers adapt delivery methods and support, not the standard.', $t),
            $this->s('Why should an assessor read the whole unit of competency before assessing?', 'To know the elements, criteria, range and evidence requirements to assess against', ['To memorise the candidate\'s address', 'To avoid collecting evidence', 'To shorten the assessment'], 'The unit defines exactly what the assessment decision must be based on.', $t),
        ];
    }

    private function planning(): array
    {
        $t = 'Training planning';

        return [
            $this->s('What should come first when planning a competency-based training session?', 'Identify the competency standard, learning outcomes and the learners\' needs', ['Decide the refreshments', 'Print the certificates', 'Fix the examination date'], 'Planning starts from the standard and the learners, then activities and resources follow.', $t),
            $this->m('Which of these describe well-written learning outcomes?', ['Specific', 'Measurable', 'Achievable within the time and resources available'], ['Written so that they cannot be observed'], 'SMART outcomes are specific, measurable, achievable, relevant and time-bound.', 'Learning outcomes'),
            $this->s('Which verb is best for a measurable learning outcome?', 'Demonstrate', ['Understand', 'Know', 'Appreciate'], 'Observable verbs such as demonstrate, list or perform can be assessed; "understand" cannot be observed directly.', 'Learning outcomes'),
            $this->tf('A session plan normally includes learning outcomes, activities, resources and a way to check learning.', true, 'These are the core elements of a session plan.', $t),
            $this->s('What does a training needs analysis (TNA) identify?', 'The gap between the skills and knowledge required and those currently held', ['The trainer\'s salary', 'The weather on the training day', 'Only the venue size'], 'TNA shows what training is needed and for whom.', 'TNA'),
            $this->s('According to adult learning principles, adults learn best when:', 'The content is relevant to their work and builds on their experience', ['They only listen to lectures', 'Their experience is ignored', 'The purpose of learning is not explained'], 'Adults are typically self-directed, bring experience and want relevance (Knowles\' andragogy).', 'Adult learning'),
            $this->m('Which of these are typically prepared before a session?', ['The competency standard and learning materials', 'Tools, equipment and materials', 'Assessment tools'], ['Unrelated advertising brochures'], 'Resources should be ready and checked before learners arrive.', $t),
            $this->s('Which sequence reflects a typical session structure?', 'Introduction, main learning activities, practice and application, review and summary', ['Only a conclusion', 'Assessment first, with no learning activities', 'A random order of topics'], 'A clear structure helps learners follow and retain what they learn.', $t),
            $this->tf('Planning should consider learners\' prior experience, literacy levels and special needs.', true, 'Knowing the group lets the trainer adjust delivery and support.', $t),
            $this->s('Which learning domain does practising a hands-on workshop task mainly belong to?', 'Psychomotor', ['Affective only', 'Cognitive only', 'None of these'], 'The psychomotor domain covers physical skills; cognitive covers knowledge; affective covers attitudes.', 'Learning domains'),
            $this->s('Which learning domain mainly concerns attitudes and values, such as a safe work attitude?', 'Affective', ['Psychomotor', 'Cognitive', 'Financial'], 'The affective domain covers attitudes, values and motivation.', 'Learning domains'),
            $this->tf('Training plans should be reviewed and improved using learner feedback and assessment results.', true, 'Continuous improvement relies on feedback and evidence.', $t),
        ];
    }

    private function delivery(): array
    {
        $t = 'Training delivery';

        return [
            $this->s('Which sequence best describes a typical skills demonstration?', 'Prepare, explain, demonstrate, learner practice, feedback', ['Demonstrate once silently with no practice', 'Assess first and teach afterwards', 'Skip practice and give feedback only'], 'Learners need explanation, a clear demonstration, and supervised practice with feedback.', 'Demonstration'),
            $this->tf('Giving learners opportunities to practise with feedback is central to developing practical skills.', true, 'Skills develop through guided practice and feedback.', 'Demonstration'),
            $this->s('Which is an example of an open question?', 'Why did you choose that sequence for the procedure?', ['Did you wear gloves?', 'Is it finished?', 'Yes or no?'], 'Open questions invite explanation and reveal understanding; closed questions invite yes/no answers.', 'Questioning'),
            $this->s('Which feedback is most helpful to a learner?', 'Specific, timely, constructive and linked to the standard', ['General praise only', 'Feedback delayed by several weeks', 'Public criticism'], 'Effective feedback tells learners what they did well and how to improve against the standard.', 'Feedback'),
            $this->m('Which of these are qualities of effective facilitation?', ['Clear communication', 'Encouraging participation', 'Managing time'], ['Talking continuously without involving learners'], 'Facilitators guide learning and involve learners.', $t),
            $this->s('Before a practical session, the trainer should:', 'Check that the workshop, tools and equipment are safe and ready', ['Skip the safety briefing to save time', 'Assume learners already know the hazards', 'Remove all protective equipment'], 'A safe, prepared environment is the trainer\'s responsibility.', 'Workshop safety'),
            $this->tf('A safety briefing should be given before learners use equipment.', true, 'Learners must know hazards and safe procedures before starting.', 'Workshop safety'),
            $this->s('A learner is struggling with a task. A good response is to:', 'Break the task into smaller steps, demonstrate again and allow more practice', ['Tell them they will not succeed', 'Ignore the difficulty', 'Lower the standard for that learner'], 'Support the learner to reach the same standard rather than lowering it.', 'Supporting learners'),
            $this->s('Kirkpatrick\'s model evaluates training at which four levels?', 'Reaction, learning, behaviour and results', ['Price, place, promotion and product', 'Plan, do, stop and end', 'Read, write, speak and listen'], 'The four levels are reaction, learning, behaviour and results.', 'Evaluation'),
            $this->tf('A group discussion can help learners connect theory to their own workplace experience.', true, 'Discussion draws on learners\' experience and supports understanding.', $t),
            $this->s('In the hierarchy of hazard controls, which is generally the MOST effective?', 'Eliminating the hazard', ['Wearing personal protective equipment', 'Administrative procedures', 'Warning signs'], 'Elimination removes the hazard; PPE is the last line of defence.', 'Workshop safety'),
            $this->tf('Delivery methods can be adapted to the group, but the competency standard to be achieved stays the same.', true, 'Flexibility applies to how learning is delivered, not to the standard.', $t),
        ];
    }

    private function assessment(): array
    {
        $t = 'Assessment';

        return [
            $this->m('Which are commonly listed principles of assessment?', ['Fairness', 'Flexibility', 'Validity', 'Reliability'], ['Secrecy of the criteria'], 'The principles are fairness, flexibility, validity and reliability.', 'Principles of assessment'),
            $this->m('Which are commonly listed rules of evidence?', ['Valid', 'Sufficient', 'Authentic', 'Current'], ['Anonymous'], 'Evidence should be valid, sufficient, authentic and current.', 'Rules of evidence'),
            $this->s('What does "authentic" evidence mean?', 'It is the candidate\'s own work', ['It is expensive to produce', 'It is very old', 'It was written by the assessor'], 'Assessors must be confident the evidence was produced by the candidate.', 'Rules of evidence'),
            $this->s('What does "current" evidence mean?', 'It reflects the candidate\'s present skills and knowledge', ['It comes from ten years ago', 'It was borrowed from another candidate', 'It is unrelated to the unit'], 'Evidence should show what the candidate can do now.', 'Rules of evidence'),
            $this->s('What does "sufficient" evidence mean?', 'There is enough evidence to be confident the candidate can perform consistently', ['One quick attempt is always enough', 'Any evidence at all will do', 'No evidence is needed'], 'Sufficiency considers the amount and variety of evidence needed for a confident judgement.', 'Rules of evidence'),
            $this->s('An assessment is valid when:', 'It assesses what it claims to assess, against the standard', ['It is short', 'Everyone passes', 'It uses only written tests'], 'Validity means the assessment actually measures the competency in the standard.', 'Principles of assessment'),
            $this->s('What does reliable assessment mean?', 'Consistent results across different assessors and occasions', ['It is always easy', 'It is always difficult', 'Only one person ever assesses'], 'Reliability is consistency of judgement.', 'Principles of assessment'),
            $this->s('An assessor watches a candidate perform a task in the workshop. This is:', 'Direct evidence', ['Third-party evidence only', 'Hearsay', 'Irrelevant evidence'], 'Direct observation is one of the strongest forms of evidence for practical skills.', 'Assessment methods'),
            $this->m('Which of these are assessment methods?', ['Observation', 'Oral questioning', 'Portfolio of evidence'], ['Guessing'], 'Observation, questioning and portfolios are common methods.', 'Assessment methods'),
            $this->tf('Reasonable adjustments may change how evidence is collected but must not change the standard to be met.', true, 'Adjustments remove barriers; the standard stays the same.', 'Fairness'),
            $this->s('What is a third-party report?', 'Evidence from someone, such as a supervisor, who has observed the candidate at work', ['Evidence invented by the assessor', 'A rumour from social media', 'A copy of another candidate\'s work'], 'Third-party reports supplement the assessor\'s own evidence collection.', 'Assessment methods'),
            $this->tf('Candidates should be told the assessment criteria, process and appeal options before assessment.', true, 'This supports fairness and transparency.', 'Fairness'),
            $this->s('Formative assessment mainly:', 'Gives feedback during learning so performance can improve', ['Makes the final certification decision', 'Is never used in training', 'Replaces training'], 'Summative assessment makes the final judgement; formative assessment supports learning along the way.', $t),
            $this->s('What is the aim of validation or moderation?', 'To ensure assessment decisions are consistent and meet the standard across assessors', ['To reduce training fees', 'To remove assessment records', 'To reward the fastest candidates'], 'Validation and moderation support reliability and quality.', 'Quality assurance'),
        ];
    }

    private function mock(): array
    {
        return [
            $this->s('The main purpose of competency-based assessment is to decide whether:', 'A candidate can perform to the standard required in the workplace', ['A candidate ranks higher than others', 'A candidate attended every class', 'A candidate has paid the fee'], 'The judgement is made against the competency standard.', 'Assessment outcomes'),
            $this->tf('Competency standards are set by each trainer for their own class.', false, 'Standards are set for the occupation, with industry input, and are not changed by individual trainers.', 'Competency standards'),
            $this->s('Performance criteria are written under which part of a unit of competency?', 'Each element', ['The venue description', 'The fee schedule', 'The class size'], 'Each element has performance criteria describing the required standard.', 'Competency standards'),
            $this->m('Which are commonly described dimensions of competency?', ['Task skills', 'Task management skills', 'Contingency management skills'], ['Ranking skills'], 'The four dimensions are task, task management, contingency management and job/role environment skills.', 'Dimensions of competency'),
            $this->s('In SMART learning outcomes, what does "M" stand for?', 'Measurable', ['Memorised', 'Managed', 'Mandatory'], 'SMART: Specific, Measurable, Achievable, Relevant, Time-bound.', 'Learning outcomes'),
            $this->s('What is the typical output of a training needs analysis?', 'Identified skill gaps and training priorities', ['A signed certificate', 'A venue invoice', 'An attendance list only'], 'TNA identifies what training is needed and for whom.', 'TNA'),
            $this->tf('Adults generally learn better when they understand why they are learning something.', true, 'Relevance and purpose are key adult learning principles.', 'Adult learning'),
            $this->s('Which of these is a psychomotor learning outcome?', 'Operate a machine safely to the standard', ['List five definitions', 'Value teamwork', 'Recall a date'], 'Psychomotor outcomes involve physical skills.', 'Learning domains'),
            $this->m('A good session plan includes:', ['Learning outcomes', 'Activities and timing', 'Resources', 'A way to check learning'], ['Personal details of other trainers'], 'These are core parts of a session plan.', 'Training planning'),
            $this->s('When demonstrating a skill, good practice is to:', 'Explain what you are doing and why, then let learners practise with feedback', ['Demonstrate silently and quickly', 'Never allow practice', 'Demonstrate only at the end of the course'], 'Explain, demonstrate, practise and give feedback.', 'Demonstration'),
            $this->tf('Constructive feedback should focus on the performance and the standard rather than on the person.', true, 'This keeps feedback specific and respectful.', 'Feedback'),
            $this->s('In the hierarchy of hazard controls, which option is generally the LEAST effective?', 'Personal protective equipment (PPE)', ['Elimination', 'Substitution', 'Engineering controls'], 'PPE relies on correct use and does not remove the hazard, so it is the last line of defence.', 'Workshop safety'),
            $this->s('Which rule of evidence asks whether the evidence is the candidate\'s own work?', 'Authenticity', ['Currency', 'Sufficiency', 'Validity'], 'Authentic evidence is produced by the candidate.', 'Rules of evidence'),
            $this->tf('One successful attempt at a complex task is always sufficient evidence of competency.', false, 'Sufficiency depends on the unit and often requires evidence across contexts or occasions.', 'Rules of evidence'),
            $this->m('Which of these are assessment methods?', ['Direct observation', 'Questioning', 'Third-party reports'], ['Random selection'], 'Observation, questioning and third-party reports are standard methods.', 'Assessment methods'),
            $this->s('After a Not Yet Competent outcome, the usual next step is:', 'Feedback, further training or practice, then reassessment', ['A permanent ban from assessment', 'Ignoring the result', 'Changing the standard'], 'The outcome means "not yet"; support and reassessment follow.', 'Assessment outcomes'),
            $this->tf('Recognition of Prior Learning allows skills gained through work experience to be assessed against the standard.', true, 'RPL assesses existing skills; the standard still has to be met.', 'RPL'),
            $this->s('Which activity helps different assessors make consistent judgements?', 'Moderation or validation', ['Longer tea breaks', 'Collecting less evidence', 'Skipping records'], 'Validation and moderation improve consistency and quality.', 'Quality assurance'),
            $this->tf('Assessment records should be kept securely and treated as confidential.', true, 'Records contain personal information and must be protected.', 'Records and ethics'),
            $this->s('Which is a reasonable adjustment for a candidate with a hearing impairment?', 'Providing written or visual instructions while keeping the same standard', ['Lowering the performance criteria', 'Skipping the assessment', 'Automatically recording Competent'], 'Adjustments change how the assessment is done, not the standard.', 'Fairness'),
        ];
    }
}
