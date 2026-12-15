<?php

namespace App\Http\Controllers\Admin;

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\Quiz;
use App\Services\Admin\QuestionManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class QuestionController extends AdminController
{
    public function index(Request $request, Quiz $quiz)
    {
        $questions = $quiz->questions()->with('options')
            ->when($request->string('q')->trim()->value(), fn ($q, $term) => $q->where('text', 'like', $this->like($term)))
            ->when($request->string('topic')->trim()->value(), fn ($q, $topic) => $q->where('topic', $topic))
            ->when(QuestionType::tryFrom((string) $request->query('type')), fn ($q, $t) => $q->where('type', $t->value))
            ->paginate(50)->withQueryString();

        $topics = $quiz->questions()->whereNotNull('topic')->distinct()->orderBy('topic')->pluck('topic');

        return view('admin.questions.index', compact('quiz', 'questions', 'topics'));
    }

    public function create(Request $request, Quiz $quiz)
    {
        $type = QuestionType::tryFrom((string) $request->query('type')) ?? QuestionType::Single;

        return view('admin.questions.form', [
            'quiz' => $quiz,
            'question' => new Question(['type' => $type, 'marks' => 1, 'is_active' => true, 'topic' => $request->query('topic')]),
        ]);
    }

    public function store(Request $request, Quiz $quiz): RedirectResponse
    {
        [$attributes, $options] = $this->validated($request);
        $question = QuestionManager::save($quiz, null, $attributes, $options);
        $this->log('question.created', $question, "Added a question to quiz {$quiz->title}");

        if ($request->boolean('add_another')) {
            return redirect()->route('admin.quizzes.questions.create', ['quiz' => $quiz, 'type' => $question->type->value, 'topic' => $question->topic])
                ->with('success', 'Question saved. Add the next one.');
        }

        return redirect()->route('admin.quizzes.questions.index', $quiz)->with('success', 'Question saved.');
    }

    /** Add several single-answer questions at once from the quick multi-add form. */
    public function storeBulk(Request $request, Quiz $quiz): RedirectResponse
    {
        $data = $request->validate([
            'questions' => ['required', 'array', 'min:1', 'max:50'],
            'questions.*.text' => ['required', 'string', 'max:5000'],
            'questions.*.explanation' => ['nullable', 'string', 'max:5000'],
            'questions.*.options' => ['required', 'array', 'min:2', 'max:'.QuestionManager::MAX_OPTIONS],
            'questions.*.options.*' => ['nullable', 'string', 'max:500'],
            'questions.*.correct' => ['required', 'integer', 'min:0'],
            'topic' => ['nullable', 'string', 'max:120'],
        ]);

        // Validate every question's options first, so one bad question creates nothing.
        $prepared = [];
        foreach ($data['questions'] as $i => $q) {
            $raw = [];
            foreach (array_values($q['options']) as $oi => $text) {
                $raw[] = ['id' => null, 'text' => $text ?? '', 'correct' => (int) $q['correct'] === $oi];
            }
            try {
                $prepared[] = [
                    'text' => $q['text'],
                    'explanation' => $q['explanation'] ?? null,
                    'options' => QuestionManager::normaliseOptions(QuestionType::Single, $raw),
                ];
            } catch (InvalidArgumentException $e) {
                throw ValidationException::withMessages(['questions' => 'Question '.($i + 1).': '.$e->getMessage()]);
            }
        }

        DB::transaction(function () use ($quiz, $prepared, $data) {
            foreach ($prepared as $p) {
                QuestionManager::save($quiz, null, [
                    'type' => QuestionType::Single->value,
                    'text' => $p['text'],
                    'explanation' => $p['explanation'],
                    'marks' => 1,
                    'topic' => $data['topic'] ?? null,
                    'is_active' => true,
                ], $p['options']);
            }
        });

        $count = count($prepared);
        $this->log('question.created', null, "Added {$count} questions to quiz {$quiz->title}");

        return redirect()->route('admin.quizzes.questions.index', $quiz)
            ->with('success', $count.' question'.($count === 1 ? '' : 's').' added.');
    }

    /**
     * The fastest way to add many questions: the admin pastes a plain-text list. Blocks are separated
     * by a blank line; the first line is the question, the rest are options, and the correct option(s)
     * start with "*". Single vs multiple answer is inferred from how many are starred.
     */
    public function storePaste(Request $request, Quiz $quiz): RedirectResponse
    {
        $data = $request->validate([
            'paste' => ['required', 'string', 'max:100000'],
            'topic' => ['nullable', 'string', 'max:120'],
        ]);

        [$prepared, $parseErrors] = $this->parsePaste($data['paste']);

        if ($prepared === []) {
            throw ValidationException::withMessages([
                'paste' => $parseErrors !== []
                    ? implode(' ', array_slice($parseErrors, 0, 4))
                    : 'No questions found. Separate each question with a blank line and mark the correct option with *.',
            ]);
        }

        DB::transaction(function () use ($quiz, $prepared, $data) {
            foreach ($prepared as $p) {
                QuestionManager::save($quiz, null, [
                    'type' => $p['type'],
                    'text' => $p['text'],
                    'explanation' => $p['explanation'],
                    'marks' => 1,
                    'topic' => $data['topic'] ?? null,
                    'is_active' => true,
                ], $p['options']);
            }
        });

        $count = count($prepared);
        $this->log('question.created', null, "Pasted {$count} questions into quiz {$quiz->title}");

        $message = $count.' question'.($count === 1 ? '' : 's').' added.';
        if ($parseErrors !== []) {
            $message .= ' '.count($parseErrors).' block'.(count($parseErrors) === 1 ? '' : 's').' skipped.';
        }

        return redirect()->route('admin.quizzes.questions.index', $quiz)
            ->with('success', $message)
            ->with('paste_errors', $parseErrors);
    }

    /**
     * Parse the pasted question list.
     *
     * @return array{0: list<array{type: string, text: string, explanation: ?string, options: list<array{id: ?int, text: string, is_correct: bool}>}>, 1: list<string>}
     */
    private function parsePaste(string $raw): array
    {
        $blocks = preg_split('/\n\s*\n/', trim(str_replace(["\r\n", "\r"], "\n", $raw))) ?: [];
        $prepared = [];
        $errors = [];
        $n = 0;

        foreach ($blocks as $block) {
            $lines = array_values(array_filter(array_map('trim', explode("\n", $block)), fn ($l) => $l !== ''));
            if ($lines === []) {
                continue;
            }
            $n++;

            $text = preg_replace('/^\s*\d+\s*[\.\):]\s*/', '', (string) array_shift($lines));
            $explanation = null;
            $rawOptions = [];

            foreach ($lines as $line) {
                if (preg_match('/^explanation\s*[:\-]\s*/i', $line)) {
                    $explanation = trim((string) preg_replace('/^explanation\s*[:\-]\s*/i', '', $line)) ?: null;

                    continue;
                }
                $correct = false;
                if (str_starts_with($line, '*')) {
                    $correct = true;
                    $line = ltrim(substr($line, 1));
                }
                // Drop an optional "A)" / "A." / "1)" style option marker.
                $line = (string) preg_replace('/^[A-Za-z0-9]\s*[\.\)]\s*/', '', $line);
                if ($line === '') {
                    continue;
                }
                $rawOptions[] = ['id' => null, 'text' => $line, 'correct' => $correct];
            }

            if (trim((string) $text) === '') {
                $errors[] = "Question {$n}: the question text is empty.";

                continue;
            }
            if (count($rawOptions) < 2) {
                $errors[] = "Question {$n}: add at least two options, each on its own line.";

                continue;
            }
            $correctCount = count(array_filter($rawOptions, fn ($o) => $o['correct']));
            if ($correctCount === 0) {
                $errors[] = "Question {$n}: mark the correct option by starting its line with *.";

                continue;
            }

            $type = $correctCount === 1 ? QuestionType::Single : QuestionType::Multiple;
            try {
                $options = QuestionManager::normaliseOptions($type, $rawOptions);
            } catch (InvalidArgumentException $e) {
                $errors[] = "Question {$n}: ".$e->getMessage();

                continue;
            }

            $prepared[] = [
                'type' => $type->value,
                'text' => trim((string) $text),
                'explanation' => $explanation,
                'options' => $options,
            ];
        }

        return [$prepared, $errors];
    }

    public function edit(Question $question)
    {
        return view('admin.questions.form', ['quiz' => $question->quiz, 'question' => $question->load('options')]);
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        [$attributes, $options] = $this->validated($request);
        QuestionManager::save($question->quiz, $question, $attributes, $options);
        $this->log('question.updated', $question, 'Updated a question');

        return redirect()->route('admin.quizzes.questions.index', $question->quiz_id)->with('success', 'Question saved.');
    }

    public function destroy(Question $question): RedirectResponse
    {
        $quizId = $question->quiz_id;
        $question->delete(); // soft delete keeps attempt history reviewable
        $this->log('question.deleted', $question, 'Deleted a question');

        return redirect()->route('admin.quizzes.questions.index', $quizId)->with('success', 'Question deleted. Past attempts keep their copy.');
    }

    public function reorder(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->applyOrder($request, $quiz->questions()->getQuery()->reorder());

        return back()->with('success', 'Order saved.');
    }

    /** @return array{0: array<string, mixed>, 1: list<array<string, mixed>>} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::enum(QuestionType::class)],
            'text' => ['required', 'string', 'max:5000'],
            'explanation' => ['nullable', 'string', 'max:5000'],
            'marks' => ['required', 'numeric', 'gt:0', 'max:100'],
            'topic' => ['nullable', 'string', 'max:120'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'options' => ['nullable', 'array', 'max:'.QuestionManager::MAX_OPTIONS],
            'options.*.id' => ['nullable', 'integer'],
            'options.*.text' => ['nullable', 'string', 'max:500'],
            'correct' => ['nullable', 'array'],
            'correct.*' => ['integer', 'min:0', 'max:50'],
            'tf_correct' => ['nullable', Rule::in(['true', 'false'])],
        ]);

        $type = QuestionType::from($data['type']);
        $correct = array_map('intval', $data['correct'] ?? []);
        $raw = [];
        foreach (($data['options'] ?? []) as $i => $option) {
            $raw[] = ['id' => $option['id'] ?? null, 'text' => $option['text'] ?? '', 'correct' => in_array((int) $i, $correct, true)];
        }

        try {
            $options = QuestionManager::normaliseOptions($type, $raw, isset($data['tf_correct']) ? $data['tf_correct'] === 'true' : null);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['options' => $e->getMessage()]);
        }

        return [[
            'type' => $type->value,
            'text' => $data['text'],
            'explanation' => $data['explanation'] ?? null,
            'marks' => $data['marks'],
            'topic' => $data['topic'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'sort' => $data['sort'] ?? null,
        ], $options];
    }
}
