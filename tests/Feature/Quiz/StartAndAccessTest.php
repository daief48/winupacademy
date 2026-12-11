<?php

namespace Tests\Feature\Quiz;

use App\Enums\AttemptStatus;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\AccessService;

class StartAndAccessTest extends QuizTestCase
{
    public function test_catalogue_lists_free_and_locked_premium_without_leaking_questions(): void
    {
        $free = $this->quiz(['title' => 'Free Warmup'], 'free');
        $premium = $this->quiz(['title' => 'Premium Mock'], 'premium');
        Question::where('quiz_id', $premium->id)->first()->update(['text' => 'PREMIUM-QUESTION-TEXT']);

        $html = $this->get(route('quizzes.index'))->assertOk()->assertSee('Free Warmup')->assertSee('Premium Mock')
            ->assertSee('Locked')->assertSee('Unlock')->getContent();
        $this->assertStringNotContainsString('PREMIUM-QUESTION-TEXT', $html);

        $detail = $this->get(route('quizzes.show', $premium))->assertOk()->assertSee('Unlock with the course')->getContent();
        $this->assertStringNotContainsString('PREMIUM-QUESTION-TEXT', $detail);
        $this->assertStringNotContainsString(route('quizzes.start', $premium), $detail);
        $this->get(route('quizzes.show', $free))->assertOk()->assertSee('Start quiz');
    }

    public function test_unpublished_quiz_is_404_for_public(): void
    {
        $quiz = $this->quiz(['is_published' => false]);
        $this->get(route('quizzes.show', $quiz))->assertNotFound();
        $this->post(route('quizzes.start', $quiz))->assertNotFound();
    }

    public function test_premium_quiz_cannot_be_started_by_guest_or_free_user_by_url(): void
    {
        $quiz = $this->quiz([], 'premium');

        $this->post(route('quizzes.start', $quiz))->assertRedirect(route('quizzes.show', $quiz))->assertSessionHas('error');
        $this->actingAs(User::factory()->create())->post(route('quizzes.start', $quiz))->assertRedirect(route('quizzes.show', $quiz));

        $this->assertSame(0, QuizAttempt::count());
    }

    public function test_premium_user_can_start_premium_quiz_and_retake_without_free_limit(): void
    {
        $quiz = $this->quiz([], 'premium');
        $user = $this->premiumUser();

        for ($i = 0; $i < 5; $i++) {
            $res = $this->actingAs($user)->post(route('quizzes.start', $quiz));
            $attempt = QuizAttempt::latest('id')->first();
            $res->assertRedirect(route('attempts.show', $attempt));
            $this->actingAs($user)->post(route('attempts.submit', $attempt));
        }
        $this->assertSame(5, QuizAttempt::count());
    }

    public function test_premium_max_attempts_is_still_enforced(): void
    {
        $quiz = $this->quiz(['max_attempts' => 1], 'premium');
        $user = $this->premiumUser();
        $a = $this->startFor($user, $quiz);
        $this->actingAs($user)->post(route('attempts.submit', $a));

        $this->actingAs($user)->post(route('quizzes.start', $quiz))->assertSessionHas('error');
        $this->assertSame(1, QuizAttempt::count());
    }

    public function test_free_user_limit_is_three_attempts(): void
    {
        $quiz = $this->quiz([], 'free');
        $user = User::factory()->create();

        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($user)->post(route('quizzes.start', $quiz));
            $this->actingAs($user)->post(route('attempts.submit', QuizAttempt::latest('id')->first()));
        }
        $this->actingAs($user)->post(route('quizzes.start', $quiz))->assertRedirect(route('quizzes.show', $quiz))->assertSessionHas('error');
        $this->assertSame(3, QuizAttempt::count());
    }

    public function test_guest_gets_one_attempt_per_quiz_via_cookie(): void
    {
        $quiz = $this->quiz([], 'free');

        $res = $this->post(route('quizzes.start', $quiz));
        $attempt = QuizAttempt::first();
        $res->assertRedirect(route('attempts.show', $attempt))->assertCookie('winup_guest');
        $this->assertNotNull($attempt->guest_token);
        $this->assertNull($attempt->user_id);

        $token = $attempt->guest_token;
        $this->asGuest($token)->post(route('attempts.submit', $attempt))->assertRedirect(route('attempts.result', $attempt));

        $this->asGuest($token)->post(route('quizzes.start', $quiz))->assertSessionHas('error');
        $this->assertSame(1, QuizAttempt::count());
    }

    public function test_open_attempt_is_resumed_not_duplicated(): void
    {
        $quiz = $this->quiz([], 'free');
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('quizzes.start', $quiz));
        $first = QuizAttempt::first();
        $this->actingAs($user)->post(route('quizzes.start', $quiz))->assertRedirect(route('attempts.show', $first));

        $this->assertSame(1, QuizAttempt::count());
    }

    public function test_untimed_quiz_has_no_expiry_and_timed_quiz_sets_it(): void
    {
        $user = User::factory()->create();
        $untimed = $this->startFor($user, $this->quiz(['duration_minutes' => null]));
        $timed = $this->startFor($user, $this->quiz(['duration_minutes' => 20]));

        $this->assertNull($untimed->expires_at);
        $this->assertEqualsWithDelta(20 * 60, now()->diffInSeconds($timed->expires_at), 3);
    }

    public function test_quiz_without_usable_questions_cannot_start(): void
    {
        $quiz = Quiz::factory()->free()->create(['course_id' => $this->course->id]);
        $this->actingAs(User::factory()->create())->post(route('quizzes.start', $quiz))->assertNotFound();
        $this->assertSame(0, QuizAttempt::count());
    }

    public function test_questions_without_a_correct_option_or_inactive_are_excluded(): void
    {
        $quiz = $this->quiz([], 'free', 2);
        $qs = Question::where('quiz_id', $quiz->id)->get();
        $qs[0]->update(['is_active' => false]);
        $qs[1]->options()->update(['is_correct' => false]);
        Question::factory()->withOptions()->create(['quiz_id' => $quiz->id]);

        $attempt = $this->startFor(User::factory()->create(), $quiz);
        $this->assertCount(1, $attempt->question_order);
    }

    public function test_idor_other_user_cannot_touch_an_attempt(): void
    {
        $quiz = $this->quiz([], 'free');
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $attempt = $this->startFor($owner, $quiz);
        $q = Question::where('quiz_id', $quiz->id)->first();

        $this->actingAs($other)->get(route('attempts.show', $attempt))->assertNotFound();
        $this->actingAs($other)->get(route('attempts.result', $attempt))->assertNotFound();
        $this->actingAs($other)->get(route('attempts.review', $attempt))->assertNotFound();
        $this->answer($attempt, $q, $this->ids($q)[0], $other)->assertNotFound();
        $this->actingAs($other)->post(route('attempts.submit', $attempt))->assertNotFound();
        $this->get(route('attempts.show', $attempt))->assertNotFound(); // anonymous without cookie

        $this->assertSame(AttemptStatus::InProgress, $attempt->fresh()->status);
        $this->assertSame(0, $attempt->responses()->count());
    }

    public function test_idor_guest_attempts_need_the_matching_cookie(): void
    {
        $quiz = $this->quiz([], 'free');
        $attempt = $this->startFor(null, $quiz, str_repeat('a', 40));

        $this->asGuest(str_repeat('b', 40))->get(route('attempts.show', $attempt))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('attempts.show', $attempt))->assertNotFound();
        $this->asGuest(str_repeat('a', 40))->get(route('attempts.show', $attempt))->assertOk();
    }

    public function test_attempts_cannot_be_addressed_by_numeric_id(): void
    {
        $quiz = $this->quiz([], 'free');
        $user = User::factory()->create();
        $attempt = $this->startFor($user, $quiz);

        $this->actingAs($user)->get('/attempts/'.$attempt->id)->assertNotFound();
    }

    public function test_guest_attempt_is_claimed_on_login_and_visible_afterwards(): void
    {
        $quiz = $this->quiz([], 'free');
        $token = str_repeat('c', 40);
        $attempt = $this->startFor(null, $quiz, $token);
        $user = User::factory()->create();

        app(AccessService::class)->claimGuestAttempts($user, $token);

        $this->actingAs($user)->get(route('attempts.show', $attempt))->assertOk();
    }

    public function test_start_is_throttled(): void
    {
        $quiz = $this->quiz([], 'premium');
        $user = User::factory()->create();
        $statuses = [];
        for ($i = 0; $i < 12; $i++) {
            $statuses[] = $this->actingAs($user)->post(route('quizzes.start', $quiz))->getStatusCode();
        }
        $this->assertContains(429, $statuses);
    }
}
