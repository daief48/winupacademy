<?php

namespace App\Services\Admin;

use App\Enums\QuestionType;
use App\Models\AnswerOption;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Single place that validates the option rules per question type and persists questions with their options.
 * Options are edited in place; removed options are soft-deleted so past attempts stay reviewable.
 */
class QuestionManager
{
    public const MIN_OPTIONS = 2;

    public const MAX_OPTIONS = 8;

    /**
     * Normalise and validate the options for a question type.
     *
     * @param  list<array{id?: int|string|null, text?: mixed, correct?: mixed}>  $options
     * @return list<array{id: ?int, text: string, is_correct: bool}>
     *
     * @throws InvalidArgumentException with an admin-readable message
     */
    public static function normaliseOptions(QuestionType $type, array $options, ?bool $trueIsCorrect = null): array
    {
        if ($type === QuestionType::TrueFalse) {
            if ($trueIsCorrect === null) {
                throw new InvalidArgumentException('Choose whether the correct answer is True or False.');
            }

            return [
                ['id' => null, 'text' => 'True', 'is_correct' => $trueIsCorrect],
                ['id' => null, 'text' => 'False', 'is_correct' => ! $trueIsCorrect],
            ];
        }

        $clean = [];
        foreach ($options as $option) {
            $text = trim((string) ($option['text'] ?? ''));
            if ($text === '') {
                continue; // blank rows are ignored
            }
            if (mb_strlen($text) > 500) {
                throw new InvalidArgumentException('Option text is limited to 500 characters.');
            }
            $clean[] = [
                'id' => isset($option['id']) && ctype_digit((string) $option['id']) ? (int) $option['id'] : null,
                'text' => $text,
                'is_correct' => filter_var($option['correct'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
        }

        $count = count($clean);
        $correct = count(array_filter($clean, fn ($o) => $o['is_correct']));

        if ($count < self::MIN_OPTIONS || $count > self::MAX_OPTIONS) {
            throw new InvalidArgumentException('Provide between '.self::MIN_OPTIONS.' and '.self::MAX_OPTIONS.' answer options.');
        }
        if ($type === QuestionType::Single && $correct !== 1) {
            throw new InvalidArgumentException('A single-answer question needs exactly one correct option.');
        }
        if ($type === QuestionType::Multiple && ($correct < 2 || $correct >= $count)) {
            throw new InvalidArgumentException('A multiple-answer question needs at least two correct options and at least one incorrect option.');
        }

        return $clean;
    }

    /**
     * Create or update the question and its options atomically.
     *
     * @param  array{type: string, text: string, explanation?: ?string, marks: mixed, topic?: ?string, is_active?: bool, sort?: ?int}  $attributes
     * @param  list<array{id: ?int, text: string, is_correct: bool}>  $options
     */
    public static function save(Quiz $quiz, ?Question $question, array $attributes, array $options): Question
    {
        return DB::transaction(function () use ($quiz, $question, $attributes, $options) {
            $question ??= new Question(['quiz_id' => $quiz->id]);
            $sort = $attributes['sort'] ?? null;
            unset($attributes['sort']);
            $question->fill($attributes + ['quiz_id' => $quiz->id]);
            if ($sort !== null) {
                $question->sort = (int) $sort;
            } elseif (! $question->exists) {
                $question->sort = (int) Question::withTrashed()->where('quiz_id', $quiz->id)->max('sort') + 1;
            }
            $question->save();

            $existing = AnswerOption::query()->where('question_id', $question->id)->orderBy('sort')->orderBy('id')->get()->keyBy('id');
            $unused = $existing->keys()->all();
            $isTrueFalse = $question->type === QuestionType::TrueFalse;

            foreach ($options as $i => $data) {
                $model = $data['id'] !== null ? $existing->get($data['id']) : null;
                if (! $model && $isTrueFalse && ($candidate = $existing->get($unused[0] ?? 0))) {
                    $model = $candidate; // reuse the old rows so history keeps pointing at live options
                }
                $model ??= new AnswerOption(['question_id' => $question->id]);
                $model->fill(['text' => $data['text'], 'is_correct' => $data['is_correct'], 'sort' => $i]);
                $model->save();
                $unused = array_values(array_diff($unused, [$model->id]));
            }

            // Anything not re-submitted is removed (soft delete).
            if ($unused) {
                AnswerOption::query()->whereIn('id', $unused)->delete();
            }

            return $question->load('options');
        });
    }
}
