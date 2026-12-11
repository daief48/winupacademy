<?php

namespace App\Services\Quiz;

use App\Enums\AttemptStatus;
use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizResponse;
use App\Models\User;
use App\Services\AccessService;
use App\Services\AttemptDecision;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttemptService
{
    /** Seconds after expires_at during which answers and the submit are still accepted. */
    public const GRACE_SECONDS = 5;

    public function __construct(private AccessService $access, private QuizScoringService $scoring) {}

    /** Attempts belonging to this person (user, or guest token) for a quiz. */
    public function attemptsFor(?User $user, Quiz $quiz, ?string $guestToken): Builder
    {
        $query = QuizAttempt::query()->where('quiz_id', $quiz->id);

        if ($user) {
            return $query->where('user_id', $user->id);
        }

        return $guestToken ? $query->where('guest_token', $guestToken) : $query->whereRaw('1 = 0');
    }

    /** Decide, then create (or resume) an attempt. The lock stops double clicks creating two attempts. */
    public function start(?User $user, Quiz $quiz, ?string $guestToken): StartOutcome
    {
        $who = $user ? 'u'.$user->id : 'g'.$guestToken;

        try {
            return Cache::lock("attempt-start:{$quiz->id}:{$who}", 10)->block(5, function () use ($user, $quiz, $guestToken) {
                $this->finaliseExpired($this->attemptsFor($user, $quiz, $guestToken));

                $decision = $this->access->attemptDecision($user, $quiz, $guestToken);
                if ($decision->reason === 'in_progress' && $decision->resumable) {
                    return new StartOutcome($decision, $decision->resumable);
                }
                if (! $decision->allowed) {
                    return new StartOutcome($decision);
                }

                $order = $this->buildOrder($quiz);
                if ($order === []) {
                    return new StartOutcome(AttemptDecision::deny('unavailable', 'This quiz has no questions yet. Please check back soon.'));
                }

                $attempt = QuizAttempt::forceCreate([
                    'quiz_id' => $quiz->id,
                    'user_id' => $user?->id,
                    'guest_token' => $user ? null : $guestToken,
                    'status' => AttemptStatus::InProgress,
                    'started_at' => now(),
                    'expires_at' => $quiz->duration_minutes ? now()->addMinutes($quiz->duration_minutes) : null,
                    'question_order' => $order,
                ]);

                return new StartOutcome($decision, $attempt, true);
            });
        } catch (LockTimeoutException) {
            return new StartOutcome(AttemptDecision::deny('busy', 'Please wait a moment and try again.'));
        }
    }

    /**
     * Presentation order, built once: active questions that can actually be answered (2+ options, at least
     * one correct), sampled to question_limit, shuffled per the quiz flags. true_false options never shuffle.
     *
     * @return list<array{question_id: int, option_ids: list<int>}>
     */
    public function buildOrder(Quiz $quiz): array
    {
        $questions = $quiz->activeQuestions()->with('options')->get()
            ->filter(fn (Question $q) => $q->options->count() >= 2 && $q->options->contains('is_correct', true))
            ->values();

        if ($quiz->question_limit && $quiz->question_limit > 0 && $questions->count() > $quiz->question_limit) {
            $keep = $questions->random($quiz->question_limit)->pluck('id')->all();
            $questions = $questions->filter(fn ($q) => in_array($q->id, $keep, true))->values();
        }

        if ($quiz->randomize_questions) {
            $questions = $questions->shuffle()->values();
        }

        return $questions->map(function (Question $q) use ($quiz) {
            $options = $q->options;
            if ($quiz->randomize_options && $q->type !== QuestionType::TrueFalse) {
                $options = $options->shuffle();
            }

            return ['question_id' => $q->id, 'option_ids' => $options->pluck('id')->values()->all()];
        })->all();
    }

    public function deadline(QuizAttempt $attempt)
    {
        return $attempt->expires_at?->copy()->addSeconds(self::GRACE_SECONDS);
    }

    public function pastGrace(QuizAttempt $attempt): bool
    {
        return $attempt->expires_at !== null && now()->greaterThan($this->deadline($attempt));
    }

    public function remainingSeconds(QuizAttempt $attempt): ?int
    {
        return $attempt->expires_at === null ? null : max(0, (int) now()->diffInSeconds($attempt->expires_at, false));
    }

    /**
     * Save (or clear, with an empty list) the answer to one question.
     *
     * @param  list<int>  $optionIds
     */
    public function saveAnswer(QuizAttempt $attempt, int $questionId, array $optionIds): void
    {
        DB::transaction(function () use ($attempt, $questionId, $optionIds) {
            $locked = QuizAttempt::query()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isInProgress() || $this->pastGrace($locked)) {
                throw new AttemptClosedException;
            }

            $entry = collect($locked->question_order)->firstWhere('question_id', $questionId);
            if (! $entry) {
                throw ValidationException::withMessages(['question_id' => 'That question is not part of this attempt.']);
            }

            $optionIds = array_values(array_unique($optionIds));
            if (array_diff($optionIds, array_map('intval', $entry['option_ids'])) !== []) {
                throw ValidationException::withMessages(['option_ids' => 'Invalid option selected.']);
            }

            $type = Question::withTrashed()->whereKey($questionId)->value('type');
            $type = $type instanceof QuestionType ? $type : QuestionType::from($type);
            if ($type !== QuestionType::Multiple && count($optionIds) > 1) {
                throw ValidationException::withMessages(['option_ids' => 'Only one option can be selected for this question.']);
            }

            $existing = QuizResponse::query()->where('quiz_attempt_id', $locked->id)->where('question_id', $questionId)->first();

            if ($optionIds === []) {
                $existing?->delete();

                return;
            }

            ($existing ?? new QuizResponse)->forceFill([
                'quiz_attempt_id' => $locked->id,
                'question_id' => $questionId,
                'selected_option_ids' => $optionIds,
                'is_correct' => null,
                'marks_awarded' => null,
                'answered_at' => now(),
            ])->save();
        });
    }

    /**
     * Close and score an attempt. Idempotent: an already closed attempt is returned untouched.
     * $expired = true marks it Expired (deadline passed), else Submitted.
     */
    public function finalise(QuizAttempt $attempt, bool $expired = false): QuizAttempt
    {
        return DB::transaction(function () use ($attempt, $expired) {
            $locked = QuizAttempt::query()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isInProgress()) {
                return $locked;
            }

            $expired = $expired || $this->pastGrace($locked);
            $stats = $this->scoring->score($locked);

            $locked->forceFill($stats + [
                'status' => $expired ? AttemptStatus::Expired : AttemptStatus::Submitted,
                'submitted_at' => $expired && $locked->expires_at ? $locked->expires_at : now(),
            ])->save();

            return $locked;
        });
    }

    /** Close any open attempt in this scope whose deadline has passed. */
    public function finaliseExpired(Builder $scope): void
    {
        (clone $scope)->where('status', AttemptStatus::InProgress)->whereNotNull('expires_at')
            ->where('expires_at', '<', now()->subSeconds(self::GRACE_SECONDS))->get()
            ->each(fn (QuizAttempt $a) => $this->finalise($a, true));
    }

    /** Recompute stored results from the saved responses (deterministic). */
    public function rescore(QuizAttempt $attempt): QuizAttempt
    {
        $attempt->forceFill($this->scoring->score($attempt))->save();

        return $attempt;
    }
}
