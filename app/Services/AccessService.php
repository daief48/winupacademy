<?php

namespace App\Services;

use App\Enums\AttemptStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Pdf;
use App\Models\PdfGrant;
use App\Models\Quiz;
use App\Models\QuizAccess;
use App\Models\QuizAttempt;
use App\Models\Setting;
use App\Models\User;

/**
 * THE place where "may this person see/do this" is decided. Server-side only:
 * never trust a client flag, route name or hidden field for premium access.
 * Admins (active) are treated as premium everywhere so they can preview content.
 */
class AccessService
{
    public const DEFAULT_GUEST_ATTEMPTS_PER_QUIZ = 1;

    public const DEFAULT_GUEST_QUIZ_LIMIT = 3;

    public const DEFAULT_FREE_USER_ATTEMPTS_PER_QUIZ = 3;

    public function hasPremium(?User $user, Course $course): bool
    {
        if (! $user || ! $user->is_active) {
            return false;
        }
        if ($user->isAdmin()) {
            return true;
        }

        return Enrollment::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->where('status', EnrollmentStatus::Active)
            ->exists();
    }

    /** True when the user has an active enrollment in any course (sidebar badge only; use hasPremium() to gate). */
    public function hasAnyPremium(?User $user): bool
    {
        if (! $user || ! $user->is_active) {
            return false;
        }

        return $user->isAdmin()
            || Enrollment::query()->where('user_id', $user->id)->where('status', EnrollmentStatus::Active)->exists();
    }

    /**
     * Entitlement to one quiz. Admins always; otherwise an active quiz_access row (bought a paid
     * quiz), or — for a quiz that still belongs to a course — that course's enrollment (legacy).
     */
    public function hasQuizAccess(?User $user, Quiz $quiz): bool
    {
        if (! $user || ! $user->is_active) {
            return false;
        }
        if ($user->isAdmin()) {
            return true;
        }

        $entitled = QuizAccess::query()
            ->where('user_id', $user->id)
            ->where('quiz_id', $quiz->id)
            ->where('status', 'active')
            ->exists();

        if ($entitled) {
            return true;
        }

        return $quiz->course_id !== null && $this->hasPremium($user, $quiz->course);
    }

    /** Premium quiz features (on-screen detailed review, topic breakdown) for a single quiz. */
    public function canUseQuizPremiumFeatures(?User $user, Quiz $quiz): bool
    {
        return $this->hasQuizAccess($user, $quiz);
    }

    /** Published, and — when still attached to a course — the course is published too. */
    public function quizIsLive(Quiz $quiz): bool
    {
        return $quiz->is_published && ($quiz->course_id === null || $quiz->course?->is_published);
    }

    /** Free quizzes are open to everyone; paid quizzes need an entitlement (purchase or admin). */
    public function canViewQuiz(?User $user, Quiz $quiz): bool
    {
        if ($user?->isAdmin()) {
            return true;
        }
        if (! $this->quizIsLive($quiz)) {
            return false;
        }

        return $quiz->isFree() || $this->hasQuizAccess($user, $quiz);
    }

    /**
     * Entitlement to read one paid PDF. Admins always; otherwise an active pdf_grant row on an
     * active account (bought the document and the admin approved the payment).
     */
    public function hasPdfAccess(?User $user, Pdf $pdf): bool
    {
        if (! $user || ! $user->is_active) {
            return false;
        }
        if ($user->isAdmin()) {
            return true;
        }

        return PdfGrant::query()
            ->where('user_id', $user->id)
            ->where('pdf_id', $pdf->id)
            ->where('status', 'active')
            ->exists();
    }

    /** Published, and — when attached to a category — that category is published too. */
    public function pdfIsLive(Pdf $pdf): bool
    {
        return $pdf->is_published && ($pdf->category_id === null || $pdf->category?->is_published);
    }

    /** Free PDFs are open to everyone; paid PDFs need an entitlement (purchase or admin). */
    public function canViewPdf(?User $user, Pdf $pdf): bool
    {
        if ($user?->isAdmin()) {
            return true;
        }
        if (! $this->pdfIsLive($pdf)) {
            return false;
        }

        return $pdf->isFree() || $this->hasPdfAccess($user, $pdf);
    }

    /** Preview lessons are public; everything else needs premium on the lesson's course. */
    public function canViewLesson(?User $user, Lesson $lesson): bool
    {
        $course = $lesson->module->course;

        if ($user?->isAdmin()) {
            return true;
        }
        if (! $course->is_published) {
            return false;
        }

        return $lesson->is_preview || $this->hasPremium($user, $course);
    }

    /** Premium-only features: review, history of premium quizzes, analytics, explanations. */
    public function canUsePremiumFeatures(?User $user, Course $course): bool
    {
        return $this->hasPremium($user, $course);
    }

    public function canStartAttempt(?User $user, Quiz $quiz, ?string $guestToken = null): bool
    {
        return $this->attemptDecision($user, $quiz, $guestToken)->allowed;
    }

    /**
     * Full decision with a reason and buyer-safe message. $guestToken is only used when $user is null
     * (see App\Support\GuestToken). Wrap start-attempt creation in a Cache::lock to stop double clicks.
     */
    public function attemptDecision(?User $user, Quiz $quiz, ?string $guestToken = null): AttemptDecision
    {
        if ($user && ! $user->is_active) {
            return AttemptDecision::deny('inactive', 'Your account is disabled.');
        }
        if (! $this->canViewQuiz($user, $quiz)) {
            $reason = $this->quizIsLive($quiz) ? 'locked' : 'unavailable';

            return AttemptDecision::deny($reason, $reason === 'locked'
                ? 'This is a paid quiz — please purchase it to start.'
                : 'This quiz is not available.');
        }

        $scope = $this->attemptScope($user, $quiz, $guestToken);

        if ($scope === null) { // guest without a token yet: no attempts so far
            $used = 0;
            $open = null;
        } else {
            $used = (clone $scope)->count();
            $open = (clone $scope)->where('status', AttemptStatus::InProgress)
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->latest('id')->first();
        }

        if ($open) {
            return AttemptDecision::deny('in_progress', 'You have an unfinished attempt.', $open);
        }

        $limit = $this->attemptLimit($user, $quiz);

        if (! $user && $limit !== null && $limit <= 0) {
            return AttemptDecision::deny('limit_reached', 'Please create an account to take this quiz.');
        }
        if ($limit !== null && $used >= $limit) {
            return AttemptDecision::deny('limit_reached', $user
                ? 'You have used all your attempts for this quiz.'
                : 'You have used all the attempts available for this quiz.');
        }

        if (! $user) {
            $tried = $guestToken
                ? QuizAttempt::query()->where('guest_token', $guestToken)->distinct()->pluck('quiz_id')
                : collect();
            $max = $this->settingInt('quiz.guest_quiz_limit', self::DEFAULT_GUEST_QUIZ_LIMIT);

            if ($tried->count() >= $max && ! $tried->contains($quiz->id)) {
                return AttemptDecision::deny('guest_quiz_limit', 'You have reached the number of free quizzes you can take right now. Please check back later.');
            }
        }

        return AttemptDecision::allow($limit === null ? null : max(0, $limit - $used - 1));
    }

    /** Max attempts for this person on this quiz, or null for unlimited. */
    public function attemptLimit(?User $user, Quiz $quiz): ?int
    {
        // Admins preview freely, and a buyer of a paid quiz may retake it as many times as they want.
        if ($user?->isAdmin()) {
            return null;
        }
        if ($user && $quiz->isPaid() && $this->hasQuizAccess($user, $quiz)) {
            return null;
        }

        $limits = [];
        if ($quiz->max_attempts !== null) {
            $limits[] = $quiz->max_attempts;
        }

        if (! $user) {
            $limits[] = $this->settingInt('quiz.guest_attempts_per_quiz', self::DEFAULT_GUEST_ATTEMPTS_PER_QUIZ);
        } elseif (! $this->hasQuizAccess($user, $quiz)) {
            $limits[] = $this->settingInt('quiz.free_user_attempts_per_quiz', self::DEFAULT_FREE_USER_ATTEMPTS_PER_QUIZ);
        }

        return $limits === [] ? null : min($limits);
    }

    /** May this person see/answer/submit this attempt? Guests match on their cookie token. */
    public function canAccessAttempt(?User $user, QuizAttempt $attempt, ?string $guestToken = null): bool
    {
        if ($attempt->user_id !== null) {
            return $user !== null && $user->is_active && $attempt->user_id === $user->id;
        }

        return $guestToken !== null && $attempt->guest_token !== null
            && hash_equals($attempt->guest_token, $guestToken);
    }

    /** Attach a guest's earlier attempts to their new account. Run automatically on login/registration. */
    public function claimGuestAttempts(User $user, string $guestToken): int
    {
        return QuizAttempt::query()
            ->whereNull('user_id')
            ->where('guest_token', $guestToken)
            ->update(['user_id' => $user->id]);
    }

    /** Attempts counted against this person's quota for this quiz; null when a guest has no token. */
    private function attemptScope(?User $user, Quiz $quiz, ?string $guestToken)
    {
        if ($user) {
            return QuizAttempt::query()->where('quiz_id', $quiz->id)->where('user_id', $user->id);
        }
        if (! $guestToken) {
            return null;
        }

        // Claimed attempts keep their guest_token, so logging out does not reset the guest quota.
        return QuizAttempt::query()->where('quiz_id', $quiz->id)->where('guest_token', $guestToken);
    }

    private function settingInt(string $key, int $default): int
    {
        $value = Setting::get($key);

        return is_numeric($value) ? max(0, (int) $value) : $default;
    }
}
