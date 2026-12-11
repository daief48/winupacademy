<?php

namespace Tests\Unit\Quiz;

use App\Services\Quiz\QuizScoringService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ScoringMatrixTest extends TestCase
{
    /** correct, selected, marks(h), negative(h), expected is_correct, expected marks(h) */
    public static function matrix(): array
    {
        return [
            'single right' => [[2], [2], 100, 0, true, 100],
            'single wrong, no negative' => [[2], [3], 100, 0, false, 0],
            'single wrong, negative' => [[2], [3], 100, 25, false, -25],
            'single skipped is free of penalty' => [[2], [], 100, 25, null, 0],
            'weighted marks' => [[2], [2], 250, 25, true, 250],
            'negative not scaled by marks' => [[2], [1], 500, 25, false, -25],
            'multiple exact' => [[1, 3], [3, 1], 200, 25, true, 200],
            'multiple partial is wrong (all or nothing)' => [[1, 3], [1], 200, 25, false, -25],
            'multiple extra is wrong' => [[1, 3], [1, 3, 4], 200, 25, false, -25],
            'multiple all selected is wrong' => [[1, 3], [1, 2, 3, 4], 200, 0, false, 0],
            'multiple disjoint wrong' => [[1, 3], [2, 4], 200, 50, false, -50],
            'true/false right' => [[9], [9], 100, 25, true, 100],
            'duplicate ids ignored' => [[5], [5, 5], 100, 25, true, 100],
            'question without correct option can never be right' => [[], [1], 100, 25, false, -25],
        ];
    }

    #[DataProvider('matrix')]
    public function test_grade_question(array $correct, array $selected, int $marks, int $neg, ?bool $isCorrect, int $expected): void
    {
        $r = (new QuizScoringService)->gradeQuestion($correct, $selected, $marks, $neg);

        $this->assertSame($isCorrect, $r['is_correct']);
        $this->assertSame($expected, $r['marks']);
    }

    public function test_summary_clamps_negative_total_to_zero_and_counts(): void
    {
        $rows = [
            ['is_correct' => false, 'marks' => -25, 'max' => 100],
            ['is_correct' => false, 'marks' => -25, 'max' => 100],
            ['is_correct' => null, 'marks' => 0, 'max' => 100],
        ];
        $s = (new QuizScoringService)->summarise($rows, 5000);

        $this->assertSame(0, $s['score']);
        $this->assertSame(300, $s['max_score']);
        $this->assertSame([0, 2, 1], [$s['correct'], $s['wrong'], $s['skipped']]);
        $this->assertSame(0.0, $s['percentage']);
        $this->assertFalse($s['passed']);
    }

    public function test_pass_mark_boundary_is_inclusive_and_exact(): void
    {
        $svc = new QuizScoringService;
        $row = fn (bool $ok) => ['is_correct' => $ok, 'marks' => $ok ? 100 : 0, 'max' => 100];

        $half = $svc->summarise([$row(true), $row(false)], 5000);
        $this->assertSame(50.0, $half['percentage']);
        $this->assertTrue($half['passed']);

        // 1 of 3 is 33.33...%: a 33.34 pass mark must not pass because of rounding
        $third = $svc->summarise([$row(true), $row(false), $row(false)], 3334);
        $this->assertFalse($third['passed']);
        $this->assertTrue($svc->summarise([$row(true), $row(false), $row(false)], 3333)['passed']);
    }

    public function test_empty_quiz_never_passes(): void
    {
        $s = (new QuizScoringService)->summarise([], 0);
        $this->assertFalse($s['passed']);
        $this->assertSame(0.0, $s['percentage']);
    }

    public function test_to_hundredths_avoids_float_drift(): void
    {
        $svc = new QuizScoringService;
        $this->assertSame(25, $svc->toHundredths('0.25'));
        $this->assertSame(110, $svc->toHundredths(1.1));
        $this->assertSame(1999, $svc->toHundredths('19.99'));
    }
}
