<?php

namespace App\Services\Quiz;

use App\Models\QuizAttempt;
use App\Services\AttemptDecision;

final class StartOutcome
{
    public function __construct(
        public readonly AttemptDecision $decision,
        public readonly ?QuizAttempt $attempt = null,
        public readonly bool $created = false,
    ) {}
}
