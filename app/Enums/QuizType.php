<?php

namespace App\Enums;

enum QuizType: string
{
    case Practice = 'practice';
    case Mock = 'mock';

    public function label(): string
    {
        return match ($this) {
            self::Practice => 'Practice',
            self::Mock => 'Mock test',
        };
    }
}
