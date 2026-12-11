<?php

namespace Tests\Feature\Quiz;

use App\Enums\QuestionType;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\Quiz\AttemptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class QuizTestCase extends TestCase
{
    use RefreshDatabase;

    protected Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->course = Course::factory()->create();
    }

    protected function quiz(array $state = [], string $access = 'free', int $single = 3, int $multiple = 0, int $tf = 0): Quiz
    {
        $quiz = Quiz::factory()->{$access}()->create(array_merge(['course_id' => $this->course->id], $state));
        Question::factory()->count($single)->withOptions()->create(['quiz_id' => $quiz->id, 'explanation' => 'SECRET-EXPLANATION']);
        Question::factory()->count($multiple)->multiple()->withOptions()->create(['quiz_id' => $quiz->id, 'explanation' => 'SECRET-EXPLANATION']);
        Question::factory()->count($tf)->trueFalse()->withOptions()->create(['quiz_id' => $quiz->id, 'explanation' => 'SECRET-EXPLANATION']);

        return $quiz;
    }

    protected function premiumUser(): User
    {
        $user = User::factory()->create();
        Enrollment::factory()->create(['user_id' => $user->id, 'course_id' => $this->course->id]);

        return $user;
    }

    /** Guest cookie as the browser would send it (encrypted). */
    protected function asGuest(string $token): static
    {
        // withCookie() encrypts the value the way the browser would have received it.
        return $this->withCookie('winup_guest', $token);
    }

    protected function startFor(?User $user, Quiz $quiz, ?string $token = null): QuizAttempt
    {
        $outcome = app(AttemptService::class)->start($user, $quiz, $token);
        $this->assertNotNull($outcome->attempt, 'attempt should start: '.$outcome->decision->message);

        return $outcome->attempt;
    }

    /** @return array{0: list<int>, 1: list<int>} [correct ids, wrong ids] for a question */
    protected function ids(Question $question): array
    {
        return [
            $question->options()->where('is_correct', true)->pluck('id')->all(),
            $question->options()->where('is_correct', false)->pluck('id')->all(),
        ];
    }

    protected function answer(QuizAttempt $attempt, Question $q, array $optionIds, ?User $user = null)
    {
        $req = $user ? $this->actingAs($user) : $this;

        return $req->putJson(route('attempts.answer', $attempt), ['question_id' => $q->id, 'option_ids' => $optionIds]);
    }

    protected function qType(string $type): QuestionType
    {
        return QuestionType::from($type);
    }
}
