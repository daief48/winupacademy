<?php

namespace Tests\Feature\Quiz;

use App\Enums\AttemptStatus;
use App\Models\Question;
use App\Models\User;
use App\Services\Quiz\AttemptService;

class ScoringFlowTest extends QuizTestCase
{
    public function test_end_to_end_scoring_with_negative_marking_and_multiple_choice(): void
    {
        $quiz = $this->quiz(['negative_mark' => 0.25, 'pass_mark' => 50], 'free', 2, 1, 1);
        $user = User::factory()->create();
        $attempt = $this->startFor($user, $quiz);
        $qs = Question::where('quiz_id', $quiz->id)->orderBy('id')->get(); // s1 s2 m1 tf1
        [$s1, $s2, $m, $tf] = $qs->all();

        $this->answer($attempt, $s1, $this->ids($s1)[0], $user)->assertOk();      // +1
        $this->answer($attempt, $s2, [$this->ids($s2)[1][0]], $user)->assertOk(); // -0.25
        $this->answer($attempt, $m, [$this->ids($m)[0][0]], $user)->assertOk();   // partial multiple: -0.25
        // tf skipped: 0

        $this->actingAs($user)->post(route('attempts.submit', $attempt))->assertRedirect(route('attempts.result', $attempt));

        $attempt->refresh();
        $this->assertSame(AttemptStatus::Submitted, $attempt->status);
        $this->assertEquals(0.5, (float) $attempt->score);
        $this->assertEquals(4, (float) $attempt->max_score);
        $this->assertSame([1, 2, 1], [$attempt->correct_count, $attempt->wrong_count, $attempt->skipped_count]);
        $this->assertEquals(12.5, (float) $attempt->percentage);
        $this->assertFalse($attempt->passed);

        $this->assertDatabaseHas('quiz_responses', ['quiz_attempt_id' => $attempt->id, 'question_id' => $s1->id, 'is_correct' => 1, 'marks_awarded' => 1.00]);
        $this->assertDatabaseHas('quiz_responses', ['quiz_attempt_id' => $attempt->id, 'question_id' => $m->id, 'is_correct' => 0, 'marks_awarded' => -0.25]);
    }

    public function test_multiple_choice_exact_set_scores_full_marks(): void
    {
        $quiz = $this->quiz(['negative_mark' => 1], 'free', 0, 1);
        $user = User::factory()->create();
        $attempt = $this->startFor($user, $quiz);
        $m = Question::where('quiz_id', $quiz->id)->first();

        $this->answer($attempt, $m, $this->ids($m)[0], $user)->assertOk();
        $this->actingAs($user)->post(route('attempts.submit', $attempt));

        $attempt->refresh();
        $this->assertEquals(100, (float) $attempt->percentage);
        $this->assertTrue($attempt->passed);
    }

    public function test_rescore_is_deterministic(): void
    {
        $quiz = $this->quiz(['negative_mark' => 0.5], 'free', 3);
        $user = User::factory()->create();
        $attempt = $this->startFor($user, $quiz);
        $q = Question::where('quiz_id', $quiz->id)->first();
        $this->answer($attempt, $q, [$this->ids($q)[1][0]], $user);
        $this->actingAs($user)->post(route('attempts.submit', $attempt));

        $first = $attempt->fresh()->only(['score', 'max_score', 'correct_count', 'wrong_count', 'skipped_count', 'percentage', 'passed']);
        $svc = app(AttemptService::class);
        $svc->rescore($attempt->fresh());
        $svc->rescore($attempt->fresh());

        $this->assertEquals($first, $attempt->fresh()->only(array_keys($first)));
    }

    public function test_later_admin_edit_of_options_cannot_add_new_correct_options(): void
    {
        $quiz = $this->quiz([], 'free', 1);
        $user = User::factory()->create();
        $attempt = $this->startFor($user, $quiz);
        $q = Question::where('quiz_id', $quiz->id)->first();
        $original = $this->ids($q)[0];
        $newCorrect = $q->options()->create(['text' => 'Added later', 'is_correct' => true, 'sort' => 9]);
        $this->answer($attempt, $q, $original, $user)->assertOk(); // selects only the original correct

        $this->actingAs($user)->post(route('attempts.submit', $attempt));

        $this->assertEquals(100, (float) $attempt->fresh()->percentage);
        $this->assertNotNull($newCorrect->id);
    }
}
