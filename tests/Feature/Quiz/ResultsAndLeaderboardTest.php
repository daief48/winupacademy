<?php

namespace Tests\Feature\Quiz;

use App\Http\Controllers\Quiz\QuizController;
use App\Models\Question;
use App\Models\User;

class ResultsAndLeaderboardTest extends QuizTestCase
{
    private function finish($user, $quiz, bool $allCorrect = true)
    {
        $attempt = $this->startFor($user, $quiz);
        foreach (Question::where('quiz_id', $quiz->id)->orderBy('id')->get() as $i => $q) {
            [$right, $wrong] = $this->ids($q);
            $this->answer($attempt, $q, ($allCorrect || $i > 0) ? $right : [$wrong[0]], $user)->assertOk();
        }
        $this->actingAs($user)->post(route('attempts.submit', $attempt));

        return $attempt->fresh();
    }

    public function test_free_user_sees_score_but_no_correct_answers_or_explanations(): void
    {
        $quiz = $this->quiz([], 'free', 3);
        $user = User::factory()->create();
        $attempt = $this->finish($user, $quiz, false);

        $html = $this->actingAs($user)->get(route('attempts.result', $attempt))->assertOk()
            ->assertSee('Passed')->assertSee('Detailed review is premium')->getContent();
        $this->assertStringNotContainsString('SECRET-EXPLANATION', $html);
        $this->assertStringNotContainsString('Topic breakdown', $html);

        $this->actingAs($user)->get(route('attempts.review', $attempt))
            ->assertRedirect(route('attempts.result', $attempt))->assertSessionHas('warning');
    }

    public function test_guest_result_is_basic_and_review_is_locked(): void
    {
        $quiz = $this->quiz([], 'free', 2);
        $token = str_repeat('g', 40);
        $attempt = $this->startFor(null, $quiz, $token);
        $this->asGuest($token)->post(route('attempts.submit', $attempt));

        $this->asGuest($token)->get(route('attempts.result', $attempt))->assertOk()->assertSee('Create a free account');
        $this->asGuest($token)->get(route('attempts.review', $attempt))->assertRedirect(route('attempts.result', $attempt));
    }

    public function test_premium_user_gets_review_with_explanations_filter_and_topics(): void
    {
        $quiz = $this->quiz([], 'free', 3);
        Question::where('quiz_id', $quiz->id)->orderBy('id')->get()->each(fn ($q, $i) => $q->update(['topic' => $i === 0 ? 'Safety' : 'Tools']));
        $user = $this->premiumUser(); // premium on the quiz's course, even though the quiz is free
        $attempt = $this->finish($user, $quiz, false);
        $firstQuestion = Question::where('quiz_id', $quiz->id)->orderBy('id')->first();

        $this->actingAs($user)->get(route('attempts.result', $attempt))->assertOk()
            ->assertSee('Topic breakdown')->assertSee('Safety')->assertSee('Tools')->assertDontSee('Detailed review is premium');

        $all = $this->actingAs($user)->get(route('attempts.review', $attempt))->assertOk()->assertSee('SECRET-EXPLANATION')->getContent();
        $this->assertSame(3, substr_count($all, 'Explanation</p>'));

        $wrong = $this->actingAs($user)->get(route('attempts.review', [$attempt, 'filter' => 'wrong']))->assertOk()->getContent();
        $this->assertSame(1, substr_count($wrong, 'Explanation</p>'));
        $this->assertStringContainsString($firstQuestion->text, $wrong);
    }

    public function test_admin_counts_as_premium_for_review(): void
    {
        $quiz = $this->quiz([], 'free', 1);
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $attempt = $this->finish($admin, $quiz);

        $this->actingAs($admin)->get(route('attempts.review', $attempt))->assertOk()->assertSee('SECRET-EXPLANATION');
    }

    public function test_revoked_premium_loses_review_but_keeps_score(): void
    {
        $quiz = $this->quiz([], 'free', 1);
        $user = $this->premiumUser();
        $attempt = $this->finish($user, $quiz);
        $user->enrollments()->update(['status' => 'revoked']);

        $this->actingAs($user)->get(route('attempts.review', $attempt))->assertRedirect(route('attempts.result', $attempt));
        $this->actingAs($user)->get(route('attempts.result', $attempt))->assertOk()->assertSee('100%');
    }

    public function test_leaderboard_is_404_unless_enabled(): void
    {
        $quiz = $this->quiz(['leaderboard_enabled' => false], 'free');
        $this->get(route('quizzes.leaderboard', $quiz))->assertNotFound();
    }

    public function test_leaderboard_shows_best_attempt_per_user_with_minimal_names(): void
    {
        $quiz = $this->quiz(['leaderboard_enabled' => true], 'free', 2);
        $alice = User::factory()->create(['name' => 'Alice Rahman', 'email' => 'alice-secret@example.com']);
        $bob = User::factory()->create(['name' => 'Bob', 'email' => 'bob-secret@example.com']);
        $this->finish($alice, $quiz, false); // 50%
        $this->finish($alice, $quiz, true);  // 100%
        $this->finish($bob, $quiz, false);   // 50%
        $guestToken = str_repeat('z', 40);
        $g = $this->startFor(null, $quiz, $guestToken);
        $this->asGuest($guestToken)->post(route('attempts.submit', $g));

        $res = $this->get(route('quizzes.leaderboard', $quiz))->assertOk();
        $html = $res->getContent();
        $res->assertSeeInOrder(['Alice R.', '100%', 'Bob', '50%']);
        $this->assertSame(1, substr_count($html, 'Alice R.'));
        $this->assertStringNotContainsString('Rahman', $html);
        $this->assertStringNotContainsString('secret@example.com', $html);
    }

    public function test_premium_quiz_leaderboard_is_not_shown_to_free_users(): void
    {
        $quiz = $this->quiz(['leaderboard_enabled' => true], 'premium');
        $premium = $this->premiumUser();
        $this->finish($premium, $quiz);

        $this->app['auth']->forgetGuards();
        $this->get(route('quizzes.leaderboard', $quiz))->assertRedirect(route('quizzes.show', $quiz));
        $this->actingAs(User::factory()->create())->get(route('quizzes.leaderboard', $quiz))->assertRedirect(route('quizzes.show', $quiz));
        $this->actingAs($premium)->get(route('quizzes.leaderboard', $quiz))->assertOk();
    }

    public function test_public_name_helper(): void
    {
        $this->assertSame('Jubair D.', QuizController::publicName('Jubair Islam Daief'));
        $this->assertSame('Bob', QuizController::publicName(' Bob '));
        $this->assertSame('Student', QuizController::publicName('   '));
        $this->assertSame('rafi A.', QuizController::publicName('rafi ahmed'));
    }

    public function test_quiz_detail_shows_rules_and_remaining_attempts(): void
    {
        $quiz = $this->quiz(['duration_minutes' => 30, 'negative_mark' => 0.25, 'pass_mark' => 60, 'max_attempts' => 2], 'free');
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('quizzes.show', $quiz))->assertOk()
            ->assertSee('30 minutes')->assertSee('Pass mark 60%')->assertSee('Negative marking: -0.25')->assertSee('2 of 2 attempts left');

        $this->finish($user, $quiz);
        $this->actingAs($user)->get(route('quizzes.show', $quiz))->assertOk()->assertSee('1 of 2 attempts left')->assertSee('Retake quiz');
    }
}
