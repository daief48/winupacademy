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
