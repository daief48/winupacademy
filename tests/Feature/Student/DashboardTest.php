<?php

namespace Tests\Feature\Student;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Order;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private Lesson $preview;

    private Lesson $locked;

    protected function setUp(): void
    {
        parent::setUp();
        $this->course = Course::factory()->create(['slug' => 'demo']);
        $module = Module::factory()->create(['course_id' => $this->course->id, 'title' => 'Module One']);
        $this->preview = Lesson::factory()->preview()->create(['module_id' => $module->id, 'title' => 'Free intro', 'content' => 'Hello **world**', 'sort' => 1]);
        $this->locked = Lesson::factory()->create(['module_id' => $module->id, 'title' => 'Secret lesson', 'content' => 'TOP-SECRET-BODY', 'sort' => 2]);
    }

    private function premiumUser(): User
    {
        $user = User::factory()->create();
        Enrollment::factory()->create(['user_id' => $user->id, 'course_id' => $this->course->id]);

        return $user;
    }

    public function test_guests_are_redirected_from_every_dashboard_route(): void
    {
        foreach (['dashboard', 'dashboard.analytics', 'dashboard.courses', 'dashboard.history', 'dashboard.orders'] as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }
        $this->get(route('dashboard.course', $this->course))->assertRedirect(route('login'));
        $this->post(route('lessons.complete', [$this->course, $this->preview]))->assertRedirect(route('login'));
    }

    public function test_unverified_users_are_sent_to_verification(): void
    {
        $this->actingAs(User::factory()->unverified()->create());
        foreach (['dashboard', 'dashboard.analytics', 'dashboard.courses', 'dashboard.history', 'dashboard.orders'] as $name) {
            $this->get(route($name))->assertRedirect(route('verification.notice'));
        }
    }

    public function test_free_dashboard_shows_free_badge_and_upgrade_cta(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Free account')
            ->assertSee(route('checkout.show', $this->course), false);
    }

    public function test_premium_dashboard_shows_progress_and_continue_card(): void
    {
        $user = $this->premiumUser();
        $user->progress()->create(['lesson_id' => $this->preview->id, 'completed_at' => now()]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Premium')
            ->assertDontSee(route('checkout.show', $this->course), false)
            ->assertSee('1 of 2 lessons completed')
            ->assertSee('Next lesson: Secret lesson');
    }

    public function test_revoked_enrollment_is_not_premium(): void
    {
        $user = User::factory()->create();
        Enrollment::factory()->revoked()->create(['user_id' => $user->id, 'course_id' => $this->course->id]);
        $this->actingAs($user)->get(route('dashboard'))->assertSee('Free account');
        $this->get(route('lessons.show', [$this->course, $this->locked]))->assertRedirect(route('courses.show', $this->course));
    }

    public function test_course_page_locks_lessons_for_free_users(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard.course', $this->course))
            ->assertOk()
            ->assertSee('Free intro')
            ->assertSee(route('lessons.show', [$this->course, $this->preview]), false)
            ->assertDontSee(route('lessons.show', [$this->course, $this->locked]), false)
            ->assertDontSee('TOP-SECRET-BODY');
    }

    public function test_course_page_links_all_lessons_for_premium(): void
    {
        $this->actingAs($this->premiumUser())->get(route('dashboard.course', $this->course))
            ->assertSee(route('lessons.show', [$this->course, $this->locked]), false);
    }

    public function test_locked_lesson_cannot_be_fetched_by_url(): void
    {
        $url = route('lessons.show', [$this->course, $this->locked]);

        $this->get($url)->assertRedirect(route('login'))->assertSessionMissing('TOP-SECRET-BODY');
        $response = $this->actingAs(User::factory()->create())->get($url);
        $response->assertRedirect(route('courses.show', $this->course));
        $this->assertStringNotContainsString('TOP-SECRET-BODY', (string) $response->getContent());
    }

    public function test_preview_lesson_is_public_and_renders_sanitised_markdown(): void
    {
        $this->preview->update(['content' => "Hello **world**\n\n<script>alert(1)</script>"]);

        $this->get(route('lessons.show', [$this->course, $this->preview]))
            ->assertOk()
            ->assertSee('<strong>world</strong>', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_premium_can_open_locked_lesson(): void
    {
        $this->actingAs($this->premiumUser())->get(route('lessons.show', [$this->course, $this->locked]))
            ->assertOk()->assertSee('TOP-SECRET-BODY')->assertSee('Mark as completed');
    }

    public function test_lesson_from_another_course_is_404(): void
    {
        $other = Course::factory()->create();
        $this->get(route('lessons.show', [$other, $this->preview]))->assertNotFound();
    }

    public function test_unpublished_course_lessons_are_hidden(): void
    {
        $this->course->update(['is_published' => false]);
        $this->get(route('lessons.show', [$this->course, $this->preview]))->assertNotFound();
        $this->actingAs($this->premiumUser())->get(route('dashboard.course', $this->course))->assertNotFound();
    }

    public function test_complete_toggle_for_premium_only(): void
    {
        $user = $this->premiumUser();
        $this->actingAs($user)->post(route('lessons.complete', [$this->course, $this->locked]))
            ->assertRedirect(route('lessons.show', [$this->course, $this->locked]));
        $this->assertDatabaseHas('user_progress', ['user_id' => $user->id, 'lesson_id' => $this->locked->id]);

        $this->post(route('lessons.complete', [$this->course, $this->locked]));
        $this->assertDatabaseMissing('user_progress', ['user_id' => $user->id, 'lesson_id' => $this->locked->id]);
    }

    public function test_free_user_cannot_complete_lessons_even_previews(): void
    {
        $free = User::factory()->create();
        $this->actingAs($free)->post(route('lessons.complete', [$this->course, $this->preview]))->assertForbidden();
        $this->post(route('lessons.complete', [$this->course, $this->locked]))->assertForbidden();
        $this->assertDatabaseCount('user_progress', 0);
    }

    public function test_orders_are_scoped_to_owner(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $mine = Order::factory()->paid()->create(['user_id' => $me->id, 'course_id' => $this->course->id]);
        $theirs = Order::factory()->paid()->create(['user_id' => $other->id, 'course_id' => $this->course->id]);

        $this->actingAs($me)->get(route('dashboard.orders'))
            ->assertOk()
            ->assertSee($mine->order_number)
            ->assertDontSee($theirs->order_number)
            ->assertSee(route('orders.receipt', $mine), false)
            ->assertDontSee(route('orders.receipt', $theirs), false);
    }

    public function test_pending_order_has_no_receipt_link(): void
    {
        $me = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $me->id, 'course_id' => $this->course->id]);
        $this->actingAs($me)->get(route('dashboard.orders'))->assertSee($order->order_number)
            ->assertDontSee(route('orders.receipt', $order), false);
    }

    public function test_history_is_scoped_to_owner(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $quizA = Quiz::factory()->free()->create(['course_id' => $this->course->id, 'title' => 'My Quiz Title']);
        $quizB = Quiz::factory()->free()->create(['course_id' => $this->course->id, 'title' => 'Other Quiz Title']);
        $mine = QuizAttempt::factory()->submitted(90)->create(['user_id' => $me->id, 'quiz_id' => $quizA->id]);
        $theirs = QuizAttempt::factory()->submitted(40)->create(['user_id' => $other->id, 'quiz_id' => $quizB->id]);

        $this->actingAs($me)->get(route('dashboard.history'))
            ->assertOk()->assertSee('My Quiz Title')->assertDontSee('Other Quiz Title')
            ->assertSee(route('attempts.result', $mine), false)->assertDontSee($theirs->uuid);

        $this->get(route('dashboard'))->assertSee('My Quiz Title')->assertDontSee('Other Quiz Title');
    }

    public function test_analytics_gated_and_scoped(): void
    {
        $quiz = Quiz::factory()->create(['course_id' => $this->course->id]);
        $question = Question::factory()->create(['quiz_id' => $quiz->id, 'topic' => 'Safety']);
        $otherQuestion = Question::factory()->create(['quiz_id' => $quiz->id, 'topic' => 'OtherTopic']);

        $premium = $this->premiumUser();
        $stranger = User::factory()->create();
        foreach ([[$premium, $question, true], [$stranger, $otherQuestion, false]] as [$u, $q, $ok]) {
            $attempt = QuizAttempt::factory()->submitted()->create(['user_id' => $u->id, 'quiz_id' => $quiz->id]);
            QuizResponse::forceCreate(['quiz_attempt_id' => $attempt->id, 'question_id' => $q->id, 'selected_option_ids' => [], 'is_correct' => $ok]);
        }

        $this->actingAs($premium)->get(route('dashboard.analytics'))
            ->assertOk()->assertSee('Safety')->assertSee('100%')->assertDontSee('OtherTopic');

        $this->actingAs($stranger)->get(route('dashboard.analytics'))
            ->assertOk()->assertSee('Premium feature')->assertDontSee('OtherTopic')->assertDontSee('Safety');
    }

    public function test_my_courses_lists_state(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard.courses'))->assertOk()->assertSee('Not enrolled');
        $this->actingAs($this->premiumUser())->get(route('dashboard.courses'))->assertOk()->assertSee('Enrolled');
    }
}
