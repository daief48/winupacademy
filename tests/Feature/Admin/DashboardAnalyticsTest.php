<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizResponse;

class DashboardAnalyticsTest extends AdminTestCase
{
    public function test_dashboard_shows_metrics_and_pending_queue(): void
    {
        $this->premiumUser();
        Order::factory()->paid()->create(['total' => 1200]);
        $payment = Payment::factory()->manual()->create(['order_id' => Order::factory()->create(['status' => 'review'])->id, 'transaction_id' => 'PENDTRX9']);

        $this->asAdmin()->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Revenue')->assertSee('৳1,200')->assertSee('Payments need review')->assertSee('PENDTRX9')
            ->assertSee(route('admin.payments.show', $payment), false);
    }

    public function test_dashboard_and_analytics_work_on_empty_database(): void
    {
        $this->asAdmin()->get(route('admin.dashboard'))->assertOk();
        $this->asAdmin()->get(route('admin.analytics'))->assertOk();
    }

    public function test_analytics_hardest_questions_and_topics(): void
    {
        $quiz = Quiz::factory()->create();
        $easy = Question::factory()->withOptions()->create(['quiz_id' => $quiz->id, 'text' => 'Easy one', 'topic' => 'Alpha']);
        $hard = Question::factory()->withOptions()->create(['quiz_id' => $quiz->id, 'text' => 'Hard one', 'topic' => 'Beta']);

        foreach ([true, true, false] as $okEasy) {
            $attempt = QuizAttempt::factory()->submitted(50)->create(['quiz_id' => $quiz->id]);
            QuizResponse::forceCreate(['quiz_attempt_id' => $attempt->id, 'question_id' => $easy->id, 'selected_option_ids' => [1], 'is_correct' => $okEasy, 'marks_awarded' => 1]);
            QuizResponse::forceCreate(['quiz_attempt_id' => $attempt->id, 'question_id' => $hard->id, 'selected_option_ids' => [1], 'is_correct' => false, 'marks_awarded' => 0]);
        }

        $response = $this->asAdmin()->get(route('admin.analytics', ['quiz' => $quiz->id]))->assertOk();
        $response->assertSee('Hard one')->assertSee('100% (3/3)')->assertSee('Beta')->assertSee('Alpha')->assertSee('66.7');
        $this->assertLessThan(strpos($response->getContent(), 'Easy one'), strpos($response->getContent(), 'Hard one'));
    }

    public function test_attempt_review_page_shows_answers(): void
    {
        $quiz = Quiz::factory()->create();
        $q = Question::factory()->withOptions()->create(['quiz_id' => $quiz->id, 'text' => 'Reviewed question']);
        $attempt = QuizAttempt::factory()->submitted(100)->create(['quiz_id' => $quiz->id, 'question_order' => [['question_id' => $q->id, 'option_ids' => $q->options->pluck('id')->all()]]]);
        QuizResponse::forceCreate(['quiz_attempt_id' => $attempt->id, 'question_id' => $q->id, 'selected_option_ids' => [$q->options->first()->id], 'is_correct' => true, 'marks_awarded' => 1]);
        $this->asAdmin()->get(route('admin.attempts.show', $attempt))->assertOk()->assertSee('Reviewed question')->assertSee('(correct)');
        $this->asAdmin()->get(route('admin.attempts.index', ['result' => 'passed']))->assertOk();
    }
}
