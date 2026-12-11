<?php

namespace App\Services\Quiz;

use App\Models\AnswerOption;
use App\Models\Question;
use App\Models\QuizAttempt;
use App\Models\QuizResponse;

/**
 * Scoring rules (deterministic, integer arithmetic in hundredths of a mark):
 *
 *  - single / true_false: the selected option must be the correct one -> +marks.
 *  - multiple: ALL-OR-NOTHING. The selected set must equal the correct set exactly -> +marks.
 *    Any other non-empty selection (a missing correct option, or an extra wrong one) is wrong.
 *    There is no partial credit, so a "select everything" strategy cannot score.
 *  - A wrong answered question costs -negative_mark (a flat amount per question, not scaled by the
 *    question's marks). An unanswered question (empty selection) scores 0 and counts as skipped.
 *  - score = max(0, sum of question marks); max_score = sum of marks of every question in the attempt;
 *    percentage = score / max_score * 100; passed = percentage >= pass_mark (compared exactly, no rounding).
 *
 * The correct set only considers options that were presented in the attempt (question_order), including
 * options that were soft-deleted afterwards, so a later edit by an admin cannot change what was asked.
 */
class QuizScoringService
{
    /**
     * Grade one question.
     *
     * @param  list<int>  $correctIds  correct option ids
     * @param  list<int>  $selectedIds  what the student selected (already restricted to presented options)
     * @return array{is_correct: ?bool, marks: int} marks in hundredths; is_correct null = skipped
     */
    public function gradeQuestion(array $correctIds, array $selectedIds, int $marksHundredths, int $negativeHundredths): array
    {
        $selected = array_values(array_unique(array_map('intval', $selectedIds)));
        if ($selected === []) {
            return ['is_correct' => null, 'marks' => 0];
        }

        $correct = array_values(array_unique(array_map('intval', $correctIds)));
        sort($selected);
        sort($correct);

        if ($correct !== [] && $selected === $correct) {
            return ['is_correct' => true, 'marks' => $marksHundredths];
        }

        return ['is_correct' => false, 'marks' => -abs($negativeHundredths)];
    }

    /**
     * Totals for a set of graded rows.
     *
     * @param  list<array{is_correct: ?bool, marks: int, max: int}>  $rows
     * @return array{score: int, max_score: int, correct: int, wrong: int, skipped: int, percentage: float, passed: bool}
     */
    public function summarise(array $rows, int $passMarkHundredths): array
    {
        $sum = $max = $correct = $wrong = $skipped = 0;
        foreach ($rows as $row) {
            $sum += $row['marks'];
            $max += $row['max'];
            match ($row['is_correct']) {
                true => $correct++,
                false => $wrong++,
                null => $skipped++,
            };
        }

        $score = max(0, $sum);
        $percentage = $max > 0 ? round($score * 100 / $max, 2) : 0.0;
        $passed = $max > 0 && $score * 10000 >= $passMarkHundredths * $max;

        return [
            'score' => $score, 'max_score' => $max, 'correct' => $correct, 'wrong' => $wrong,
            'skipped' => $skipped, 'percentage' => $percentage, 'passed' => $passed,
        ];
    }

    /**
     * Score an attempt from its stored question_order and saved responses. Writes is_correct and
     * marks_awarded on the response rows and returns the attributes to store on the attempt.
     * Calling it again always yields the same result for the same data.
     *
     * @return array<string, mixed>
     */
    public function score(QuizAttempt $attempt): array
    {
        $quiz = $attempt->quiz;
        $order = collect($attempt->question_order ?? []);
        $questionIds = $order->pluck('question_id')->all();

        $questions = Question::withTrashed()->whereIn('id', $questionIds)->get()->keyBy('id');
        $options = AnswerOption::withTrashed()->whereIn('question_id', $questionIds)->get()->groupBy('question_id');
        $responses = $attempt->responses()->get()->keyBy('question_id');

        $negative = $this->toHundredths($quiz->negative_mark);
        $rows = [];

        foreach ($order as $entry) {
            $question = $questions->get($entry['question_id']);
            if (! $question) {
                continue;
            }
            $presented = array_map('intval', $entry['option_ids'] ?? []);
            $correct = $options->get($question->id, collect())
                ->filter(fn ($o) => $o->is_correct && in_array($o->id, $presented, true))->pluck('id')->all();

            $response = $responses->get($question->id);
            $selected = $response ? array_values(array_intersect($presented, array_map('intval', $response->selected_option_ids ?? []))) : [];

            $max = $this->toHundredths($question->marks);
            $graded = $this->gradeQuestion($correct, $selected, $max, $negative);
            $rows[] = $graded + ['max' => $max];

            if ($response instanceof QuizResponse) {
                $response->forceFill([
                    'is_correct' => $graded['is_correct'],
                    'marks_awarded' => $graded['is_correct'] === null ? null : $graded['marks'] / 100,
                ])->save();
            }
        }

        $totals = $this->summarise($rows, $this->toHundredths($quiz->pass_mark));

        return [
            'score' => $totals['score'] / 100,
            'max_score' => $totals['max_score'] / 100,
            'correct_count' => $totals['correct'],
            'wrong_count' => $totals['wrong'],
            'skipped_count' => $totals['skipped'],
            'percentage' => $totals['percentage'],
            'passed' => $totals['passed'],
        ];
    }

    public function toHundredths(string|int|float|null $value): int
    {
        return (int) round(((float) $value) * 100);
    }
}
