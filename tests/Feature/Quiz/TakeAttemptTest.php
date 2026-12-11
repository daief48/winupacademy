<?php

namespace Tests\Feature\Quiz;

use App\Enums\AttemptStatus;
use App\Models\Question;
use App\Models\User;
use App\Services\Quiz\AttemptService;

class TakeAttemptTest extends QuizTestCase
{
    public function test_no_answers_or_explanations_reach_the_browser_while_in_progress(): void
    {
        $quiz = $this->quiz([], 'free', 2, 1, 1);
        $user = User::factory()->create();
        $attempt = $this->startFor($user, $quiz);
        $q = Question::where('quiz_id', $quiz->id)->first();
        $q->update(['explanation' => 'LEAKY-EXPLANATION-XYZ']);

        $html = $this->actingAs($user)->get(route('attempts.show', $attempt))->assertOk()->getContent();
        $this->assertStringNotContainsString('LEAKY-EXPLANATION-XYZ', $html);
        $this->assertStringNotContainsString('SECRET-EXPLANATION', $html);
        $this->assertStringNotContainsString('is_correct', $html);
        $this->assertStringNotContainsString('explanation', strtolower($html));

        $json = $this->answer($attempt, $q, $this->ids($q)[0], $user)->assertOk()->getContent();
        $this->assertStringNotContainsString('correct', strtolower($json));
        $this->assertSame(['saved', 'answered', 'remaining'], array_keys(json_decode($json, true)));
    }

    public function test_result_and_review_are_not_available_while_in_progress(): void
    {
        $quiz = $this->quiz([], 'premium');
        $user = $this->premiumUser();
        $attempt = $this->startFor($user, $quiz);

        $this->actingAs($user)->get(route('attempts.result', $attempt))->assertRedirect(route('attempts.show', $attempt));
        $this->actingAs($user)->get(route('attempts.review', $attempt))->assertRedirect(route('attempts.show', $attempt));
    }

    public function test_answer_validation_rejects_foreign_ids_and_bad_shapes(): void
    {
        $quiz = $this->quiz([], 'free', 2, 1);
        $other = $this->quiz([], 'free', 1);
        $user = User::factory()->create();
        $attempt = $this->startFor($user, $quiz);
        [$single, , $multi] = Question::where('quiz_id', $quiz->id)->orderBy('id')->get()->all();
        $foreign = Question::where('quiz_id', $other->id)->first();
        $this->actingAs($user);

        // question of another quiz
        $this->answer($attempt, $foreign, $this->ids($foreign)[0], $user)->assertStatus(422);
        // option of another question
        $this->answer($attempt, $single, $this->ids($foreign)[0], $user)->assertStatus(422);
        // two options for a single-choice question
        $two = $single->options()->pluck('id')->take(2)->all();
        $this->answer($attempt, $single, $two, $user)->assertStatus(422);
        // non integer / missing
        $this->actingAs($user)->putJson(route('attempts.answer', $attempt), ['question_id' => 'x', 'option_ids' => ['a']])->assertStatus(422);
        $this->actingAs($user)->putJson(route('attempts.answer', $attempt), ['question_id' => $single->id])->assertStatus(422);
        // multiple allows several
        $this->answer($attempt, $multi, $multi->options()->pluck('id')->take(2)->all(), $user)->assertOk();

        $this->assertSame(1, $attempt->responses()->count());
    }

    public function test_answers_overwrite_and_can_be_cleared(): void
    {
        $quiz = $this->quiz([], 'free', 1);
        $user = User::factory()->create();
        $attempt = $this->startFor($user, $quiz);
        $q = Question::where('quiz_id', $quiz->id)->first();
        [$right, $wrong] = $this->ids($q);

        $this->answer($attempt, $q, [$wrong[0]], $user)->assertOk();
        $this->answer($attempt, $q, [$right[0]], $user)->assertOk()->assertJson(['answered' => 1]);
        $this->assertSame([$right[0]], $attempt->responses()->first()->selected_option_ids);

        $this->answer($attempt, $q, [], $user)->assertOk()->assertJson(['answered' => 0]);
    }

    public function test_reload_shows_saved_answers_and_same_order(): void
    {
        $quiz = $this->quiz(['randomize_questions' => true, 'randomize_options' => true], 'free', 8);
        $user = User::factory()->create();
        $attempt = $this->startFor($user, $quiz);
        $q = Question::find($attempt->question_order[2]['question_id']);
        $pick = $attempt->question_order[2]['option_ids'][1];
        $this->answer($attempt, $q, [$pick], $user)->assertOk();

        $orderOf = fn ($html) => array_values(array_unique(array_map('intval', preg_match_all('/name="q(\d+)"/', $html, $m) ? $m[1] : [])));
        $one = $this->actingAs($user)->get(route('attempts.show', $attempt));
        $two = $this->actingAs($user)->get(route('attempts.show', $attempt));

        $expected = array_column($attempt->question_order, 'question_id');
        $this->assertSame($expected, $orderOf($one->getContent()));
        $this->assertSame($expected, $orderOf($two->getContent()));
        $two->assertViewHas('answers', fn ($a) => ((array) $a)[$q->id] === [$pick]);
    }

    public function test_server_timer_rejects_late_answers_and_scores_what_was_saved(): void
    {
        $quiz = $this->quiz(['duration_minutes' => 10, 'negative_mark' => 0], 'free', 2);
        $user = User::factory()->create();
        $attempt = $this->startFor($user, $quiz);
        [$a, $b] = Question::where('quiz_id', $quiz->id)->orderBy('id')->get()->all();

        $this->answer($attempt, $a, $this->ids($a)[0], $user)->assertOk();

        $this->travelTo(now()->addMinutes(10)->addSeconds(3)); // inside grace
        $this->answer($attempt, $b, $this->ids($b)[0], $user)->assertOk();

        $this->travel(5)->seconds(); // beyond grace
        $this->answer($attempt, $b, $this->ids($b)[1], $user)->assertStatus(409)->assertJson(['closed' => true]);

        $attempt->refresh();
        $this->assertSame(AttemptStatus::Expired, $attempt->status);
        $this->assertSame(2, $attempt->correct_count);
        $this->assertEquals(100, (float) $attempt->percentage);
    }

    public function test_late_submit_after_grace_is_marked_expired_but_scored(): void
    {
        $quiz = $this->quiz(['duration_minutes' => 5], 'free', 2);
        $user = User::factory()->create();
        $attempt = $this->startFor($user, $quiz);
        $a = Question::where('quiz_id', $quiz->id)->first();
        $this->answer($attempt, $a, $this->ids($a)[0], $user)->assertOk();

        $this->travel(6)->minutes();
        $this->actingAs($user)->post(route('attempts.submit', $attempt))->assertRedirect(route('attempts.result', $attempt));

        $attempt->refresh();
        $this->assertSame(AttemptStatus::Expired, $attempt->status);
        $this->assertSame([1, 0, 1], [$attempt->correct_count, $attempt->wrong_count, $attempt->skipped_count]);
        $this->actingAs($user)->get(route('attempts.result', $attempt))->assertOk()->assertSee('Time ran out');
    }

    public function test_submit_within_grace_counts_as_submitted(): void
    {
        $quiz = $this->quiz(['duration_minutes' => 5], 'free', 1);
        $user = User::factory()->create();
        $attempt = $this->startFor($user, $quiz);

        $this->travelTo(now()->addMinutes(5)->addSeconds(2));
        $this->actingAs($user)->post(route('attempts.submit', $attempt));

        $this->assertSame(AttemptStatus::Submitted, $attempt->fresh()->status);
    }

    public function test_opening_an_expired_attempt_finalises_it_and_frees_the_slot(): void
    {
        $quiz = $this->quiz(['duration_minutes' => 5], 'free', 1);
        $user = User::factory()->create();
        $attempt = $this->startFor($user, $quiz);

        $this->travel(6)->minutes();
        $this->actingAs($user)->get(route('attempts.show', $attempt))->assertRedirect(route('attempts.result', $attempt));
        $this->assertSame(AttemptStatus::Expired, $attempt->fresh()->status);

        $this->actingAs($user)->post(route('quizzes.start', $quiz))->assertRedirect(); // a fresh attempt is allowed (limit 3)
        $this->assertSame(2, $user->quizAttempts()->count());
    }

    public function test_expired_open_attempt_is_closed_when_starting_again(): void
    {
        $quiz = $this->quiz(['duration_minutes' => 5], 'free', 1);
        $user = User::factory()->create();
        $first = $this->startFor($user, $quiz);

        $this->travel(7)->minutes();
        $second = app(AttemptService::class)->start($user, $quiz, null)->attempt;

        $this->assertNotSame($first->id, $second->id);
        $this->assertSame(AttemptStatus::Expired, $first->fresh()->status);
    }

    public function test_double_submit_is_idempotent(): void
    {
        $quiz = $this->quiz([], 'free', 2);
        $user = User::factory()->create();
        $attempt = $this->startFor($user, $quiz);
        $a = Question::where('quiz_id', $quiz->id)->first();
        $this->answer($attempt, $a, $this->ids($a)[0], $user);

        $this->actingAs($user)->post(route('attempts.submit', $attempt));
        $at = $attempt->fresh()->submitted_at;
        $this->travel(2)->minutes();
        $this->actingAs($user)->post(route('attempts.submit', $attempt))->assertRedirect(route('attempts.result', $attempt));

        $fresh = $attempt->fresh();
        $this->assertEquals($at, $fresh->submitted_at);
        $this->assertSame(1, $fresh->correct_count);
    }

    public function test_answers_after_submit_are_rejected(): void
    {
        $quiz = $this->quiz([], 'free', 1);
        $user = User::factory()->create();
        $attempt = $this->startFor($user, $quiz);
        $a = Question::where('quiz_id', $quiz->id)->first();
        $this->actingAs($user)->post(route('attempts.submit', $attempt));

        $this->answer($attempt, $a, $this->ids($a)[0], $user)->assertStatus(409);
        $this->assertSame(0, $attempt->responses()->count());
        $this->assertSame(0, $attempt->fresh()->correct_count);
    }

    public function test_answer_endpoint_is_throttled(): void
    {
        $quiz = $this->quiz([], 'free', 1);
        $user = User::factory()->create();
        $attempt = $this->startFor($user, $quiz);
        $a = Question::where('quiz_id', $quiz->id)->first();

        $codes = [];
        for ($i = 0; $i < 185; $i++) {
            $codes[] = $this->answer($attempt, $a, [], $user)->getStatusCode();
        }
        $this->assertContains(429, $codes);
    }

    public function test_question_and_option_randomisation_and_limit(): void
    {
        $quiz = $this->quiz(['randomize_questions' => true, 'randomize_options' => true, 'question_limit' => 6], 'free', 8, 0, 4);
        $svc = app(AttemptService::class);

        $orders = collect(range(1, 8))->map(fn () => $svc->buildOrder($quiz));
        $this->assertTrue($orders->every(fn ($o) => count($o) === 6));
        $this->assertGreaterThan(1, $orders->map(fn ($o) => json_encode($o))->unique()->count(), 'orders should vary');

        foreach ($orders->flatten(1) as $entry) {
            $this->assertSame(
                Question::find($entry['question_id'])->options()->pluck('id')->sort()->values()->all(),
                collect($entry['option_ids'])->sort()->values()->all(),
            );
        }
    }

    public function test_true_false_options_are_never_shuffled_and_flags_off_keep_order(): void
    {
        $quiz = $this->quiz(['randomize_questions' => false, 'randomize_options' => true], 'free', 2, 0, 3);
        $svc = app(AttemptService::class);

        for ($i = 0; $i < 6; $i++) {
            $order = $svc->buildOrder($quiz);
            foreach ($order as $entry) {
                $q = Question::find($entry['question_id']);
                if ($q->type->value === 'true_false') {
                    $this->assertSame($q->options()->pluck('id')->all(), $entry['option_ids']);
                }
            }
            $this->assertSame(Question::where('quiz_id', $quiz->id)->orderBy('sort')->orderBy('id')->pluck('id')->all(), array_column($order, 'question_id'));
        }
    }
}
