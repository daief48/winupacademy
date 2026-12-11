<?php

namespace App\Services\Quiz;

use App\Models\AnswerOption;
use App\Models\Question;
use App\Models\QuizAttempt;

/**
 * Builds the post-submission review (correct answers, explanations). Premium-only: callers must have
 * checked AccessService::canUsePremiumFeatures() and that the attempt is closed. Never call this for an
 * in-progress attempt.
 */
class AttemptReviewService
{
    /**
     * @return list<array<string, mixed>> one item per question in attempt order
     */
    public function items(QuizAttempt $attempt): array
    {
        abort_if($attempt->isInProgress(), 403);

        $order = collect($attempt->question_order ?? []);
        $ids = $order->pluck('question_id')->all();
        $questions = Question::withTrashed()->whereIn('id', $ids)->get()->keyBy('id');
        $options = AnswerOption::withTrashed()->whereIn('question_id', $ids)->get()->keyBy('id');
        $responses = $attempt->responses()->get()->keyBy('question_id');

        $items = [];
        foreach ($order as $i => $entry) {
            $q = $questions->get($entry['question_id']);
            if (! $q) {
                continue;
            }
            $response = $responses->get($q->id);
            $selected = array_map('intval', $response?->selected_option_ids ?? []);
            $opts = collect($entry['option_ids'])->map(fn ($id) => $options->get($id))->filter()->values();

            $items[] = [
                'number' => $i + 1,
                'question' => $q,
                'options' => $opts,
                'selected' => $selected,
                'correct' => $opts->where('is_correct', true)->pluck('id')->all(),
                'status' => $response === null ? 'skipped' : ($response->is_correct ? 'correct' : 'wrong'),
                'marks_awarded' => $response?->marks_awarded,
                'max_marks' => $q->marks,
            ];
        }

        return $items;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array{topic: string, total: int, correct: int, wrong: int, skipped: int, percent: int}>
     */
    public function topics(array $items): array
    {
        $by = [];
        foreach ($items as $item) {
            $topic = $item['question']->topic ?: 'General';
            $by[$topic] ??= ['topic' => $topic, 'total' => 0, 'correct' => 0, 'wrong' => 0, 'skipped' => 0];
            $by[$topic]['total']++;
            $by[$topic][$item['status']]++;
        }

        return collect($by)->map(fn ($t) => $t + ['percent' => (int) round($t['correct'] * 100 / max(1, $t['total']))])
            ->sortBy('percent')->values()->all();
    }
}
