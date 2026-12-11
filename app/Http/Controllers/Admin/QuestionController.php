<?php

namespace App\Http\Controllers\Admin;

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\Quiz;
use App\Services\Admin\QuestionManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
