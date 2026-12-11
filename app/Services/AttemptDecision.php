<?php

namespace App\Services;

use App\Models\QuizAttempt;

/**
 * Result of AccessService::attemptDecision().
 * reason: ok | unavailable | locked | inactive | in_progress | limit_reached | guest_quiz_limit
 */
final class AttemptDecision
{
    public function __construct(
        public readonly bool $allowed,
        public readonly string $reason,
        public readonly string $message = '',
        public readonly ?int $remaining = null,   // attempts left after this one is allowed; null = unlimited
        public readonly ?QuizAttempt $resumable = null, // set when reason === 'in_progress'
    ) {}

    public static function allow(?int $remaining): self
    {
        return new self(true, 'ok', '', $remaining);
    }

    public static function deny(string $reason, string $message, ?QuizAttempt $resumable = null): self
    {
        return new self(false, $reason, $message, 0, $resumable);
    }
}
