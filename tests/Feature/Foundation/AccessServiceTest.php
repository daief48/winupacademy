<?php

namespace Tests\Feature\Foundation;

use App\Enums\AttemptStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Setting;
use App\Models\User;
use App\Services\AccessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessServiceTest extends TestCase
{
    use RefreshDatabase;

    private AccessService $access;

    protected function setUp(): void
    {
        parent::setUp();
        $this->access = new AccessService;
    }

    private function attempt(Quiz $quiz, ?User $user, ?string $token = null, array $state = []): QuizAttempt
    {
        return QuizAttempt::forceCreate(array_merge([
            'quiz_id' => $quiz->id,
            'user_id' => $user?->id,
            'guest_token' => $user ? null : $token,
            'status' => AttemptStatus::Submitted,
        ], $state));
    }

    public function test_premium_requires_an_active_enrollment_on_that_course_by_an_active_user(): void
    {
        $course = Course::factory()->create();
        $other = Course::factory()->create();
        $buyer = User::factory()->create();
        Enrollment::factory()->create(['user_id' => $buyer->id, 'course_id' => $course->id]);

        $this->assertTrue($this->access->hasPremium($buyer, $course));
        $this->assertFalse($this->access->hasPremium($buyer, $other));
        $this->assertFalse($this->access->hasPremium(null, $course));
        $this->assertFalse($this->access->hasPremium(User::factory()->create(), $course));
        $this->assertFalse($this->access->hasPremium($buyer->forceFill(['is_active' => false]), $course));
    }

    public function test_revoked_enrollments_grant_nothing_and_admins_always_pass(): void
    {
        $course = Course::factory()->create();
        $revoked = User::factory()->create();
        Enrollment::factory()->revoked()->create(['user_id' => $revoked->id, 'course_id' => $course->id]);

        $this->assertFalse($this->access->hasPremium($revoked, $course));
        $this->assertTrue($this->access->hasPremium(User::factory()->admin()->create(), $course));
        $this->assertFalse($this->access->hasPremium(User::factory()->admin()->inactive()->create(), $course));
        $this->assertFalse($this->access->hasAnyPremium($revoked));
    }

    public function test_quiz_visibility_follows_access_publication_and_enrollment(): void
    {
        $course = Course::factory()->create();
        $free = Quiz::factory()->free()->create(['course_id' => $course->id]);
        $premium = Quiz::factory()->premium()->create(['course_id' => $course->id]);
        $draft = Quiz::factory()->free()->unpublished()->create(['course_id' => $course->id]);
        $hiddenCourse = Quiz::factory()->free()->create(['course_id' => Course::factory()->unpublished()->create()->id]);
        $buyer = User::factory()->create();
        Enrollment::factory()->create(['user_id' => $buyer->id, 'course_id' => $course->id]);

        $this->assertTrue($this->access->canViewQuiz(null, $free));
        $this->assertFalse($this->access->canViewQuiz(null, $premium));
        $this->assertFalse($this->access->canViewQuiz(User::factory()->create(), $premium));
        $this->assertTrue($this->access->canViewQuiz($buyer, $premium));
        $this->assertFalse($this->access->canViewQuiz($buyer, $draft));
        $this->assertFalse($this->access->canViewQuiz(null, $hiddenCourse));
        $this->assertTrue($this->access->canViewQuiz(User::factory()->admin()->create(), $draft));
    }

    public function test_lessons_are_public_only_when_marked_preview(): void
    {
        $course = Course::factory()->create();
        $module = Module::factory()->create(['course_id' => $course->id]);
        $preview = Lesson::factory()->preview()->create(['module_id' => $module->id]);
        $locked = Lesson::factory()->create(['module_id' => $module->id]);
        $buyer = User::factory()->create();
        Enrollment::factory()->create(['user_id' => $buyer->id, 'course_id' => $course->id]);

        $this->assertTrue($this->access->canViewLesson(null, $preview));
        $this->assertFalse($this->access->canViewLesson(null, $locked));
        $this->assertTrue($this->access->canViewLesson($buyer, $locked));
    }

    public function test_guests_get_one_free_attempt_per_quiz_by_default(): void
    {
        $quiz = Quiz::factory()->free()->create();
        $token = str_repeat('a', 40);

        $this->assertTrue($this->access->canStartAttempt(null, $quiz, $token));
        $this->assertTrue($this->access->canStartAttempt(null, $quiz, null));

        $this->attempt($quiz, null, $token);
        $decision = $this->access->attemptDecision(null, $quiz, $token);

        $this->assertFalse($decision->allowed);
        $this->assertSame('limit_reached', $decision->reason);
        $this->assertTrue($this->access->canStartAttempt(null, $quiz, str_repeat('b', 40)), 'another visitor is unaffected');
    }

    public function test_guest_limits_come_from_settings_and_zero_blocks_guests(): void
    {
        $quiz = Quiz::factory()->free()->create();
        $token = str_repeat('a', 40);

        Setting::set('quiz.guest_attempts_per_quiz', 2);
        $this->attempt($quiz, null, $token);
        $this->assertTrue($this->access->canStartAttempt(null, $quiz, $token));

        Setting::set('quiz.guest_attempts_per_quiz', 0);
        $this->assertSame('limit_reached', $this->access->attemptDecision(null, $quiz, $token)->reason);
    }

    public function test_guests_can_only_try_a_limited_number_of_different_free_quizzes(): void
    {
        $token = str_repeat('a', 40);
        Setting::set('quiz.guest_quiz_limit', 2);
        $quizzes = Quiz::factory()->free()->count(3)->create();

        $this->attempt($quizzes[0], null, $token);
        $this->attempt($quizzes[1], null, $token);

        $this->assertSame('guest_quiz_limit', $this->access->attemptDecision(null, $quizzes[2], $token)->reason);
        $this->assertTrue($this->access->canStartAttempt(null, $quizzes[2], str_repeat('z', 40)));
    }

    public function test_guests_cannot_start_premium_quizzes(): void
    {
        $decision = $this->access->attemptDecision(null, Quiz::factory()->premium()->create(), str_repeat('a', 40));

        $this->assertFalse($decision->allowed);
        $this->assertSame('locked', $decision->reason);
    }

    public function test_free_users_are_limited_per_quiz_but_premium_users_are_not(): void
    {
        $course = Course::factory()->create();
        $free = Quiz::factory()->free()->create(['course_id' => $course->id]);
        $user = User::factory()->create();
        $buyer = User::factory()->create();
        Enrollment::factory()->create(['user_id' => $buyer->id, 'course_id' => $course->id]);

        foreach (range(1, 3) as $i) {
            $this->assertTrue($this->access->canStartAttempt($user, $free), "free attempt $i");
            $this->attempt($free, $user);
            $this->attempt($free, $buyer);
        }

        $this->assertFalse($this->access->canStartAttempt($user, $free));
        $this->assertTrue($this->access->canStartAttempt($buyer, $free), 'premium ignores the free limit');
    }

    public function test_quiz_max_attempts_applies_to_premium_users(): void
    {
        $course = Course::factory()->create();
        $mock = Quiz::factory()->mock()->create(['course_id' => $course->id, 'max_attempts' => 2]);
        $buyer = User::factory()->create();
        Enrollment::factory()->create(['user_id' => $buyer->id, 'course_id' => $course->id]);

        $this->attempt($mock, $buyer);
        $this->assertSame(0, $this->access->attemptDecision($buyer, $mock)->remaining);
        $this->attempt($mock, $buyer);

        $this->assertSame('limit_reached', $this->access->attemptDecision($buyer, $mock)->reason);
    }

    public function test_an_open_attempt_must_be_resumed_but_an_expired_one_must_not(): void
    {
        $quiz = Quiz::factory()->free()->create();
        $user = User::factory()->create();
        $open = $this->attempt($quiz, $user, null, ['status' => AttemptStatus::InProgress, 'expires_at' => now()->addMinutes(10)]);

        $decision = $this->access->attemptDecision($user, $quiz);
        $this->assertSame('in_progress', $decision->reason);
        $this->assertSame($open->id, $decision->resumable->id);

        $open->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->assertNotSame('in_progress', $this->access->attemptDecision($user, $quiz)->reason);
    }

    public function test_disabled_users_cannot_start_attempts(): void
    {
        $this->assertSame('inactive', $this->access->attemptDecision(User::factory()->inactive()->create(), Quiz::factory()->free()->create())->reason);
    }

    public function test_attempt_ownership_is_enforced_for_users_and_guests(): void
    {
        $quiz = Quiz::factory()->free()->create();
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $token = str_repeat('a', 40);
        $mine = $this->attempt($quiz, $owner);
        $guestOwned = $this->attempt($quiz, null, $token);

        $this->assertTrue($this->access->canAccessAttempt($owner, $mine));
        $this->assertFalse($this->access->canAccessAttempt($stranger, $mine));
        $this->assertFalse($this->access->canAccessAttempt(null, $mine, $token));
        $this->assertTrue($this->access->canAccessAttempt(null, $guestOwned, $token));
        $this->assertFalse($this->access->canAccessAttempt(null, $guestOwned, str_repeat('b', 40)));
        $this->assertFalse($this->access->canAccessAttempt(null, $guestOwned, null));
    }

    public function test_claiming_guest_attempts_moves_them_to_the_user_but_keeps_the_guest_quota_used(): void
    {
        $quiz = Quiz::factory()->free()->create();
        $token = str_repeat('a', 40);
        $attempt = $this->attempt($quiz, null, $token);
        $user = User::factory()->create();

        $this->assertSame(1, $this->access->claimGuestAttempts($user, $token));

        $this->assertSame($user->id, $attempt->fresh()->user_id);
        $this->assertSame(1, $user->quizAttempts()->count());
        $this->assertFalse($this->access->canStartAttempt(null, $quiz, $token), 'logging out must not reset the guest quota');
    }
}
