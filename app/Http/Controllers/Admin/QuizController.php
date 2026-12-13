<?php

namespace App\Http\Controllers\Admin;

use App\Enums\QuizAccess;
use App\Enums\QuizType;
use App\Models\Course;
use App\Models\Module;
use App\Models\Quiz;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QuizController extends AdminController
{
    public function index(Request $request)
    {
        $quizzes = Quiz::query()->with('course:id,title')
            ->withCount(['questions', 'attempts as submitted_attempts_count' => fn ($q) => $q->where('status', 'submitted')])
            ->when($request->string('q')->trim()->value(), fn ($q, $term) => $q->where('title', 'like', $this->like($term)))
            ->when(QuizType::tryFrom((string) $request->query('type')), fn ($q, $t) => $q->where('type', $t->value))
            ->when(QuizAccess::tryFrom((string) $request->query('access')), fn ($q, $a) => $q->where('access', $a->value))
            ->when($request->query('status') === 'published', fn ($q) => $q->where('is_published', true))
            ->when($request->query('status') === 'draft', fn ($q) => $q->where('is_published', false))
            ->when($request->integer('course'), fn ($q, $id) => $q->where('course_id', $id))
            ->orderBy('course_id')->orderBy('sort')->orderBy('id')
            ->paginate(self::PER_PAGE)->withQueryString();

        return view('admin.quizzes.index', ['quizzes' => $quizzes, 'courses' => Course::orderBy('title')->pluck('title', 'id')]);
    }

    public function create(Request $request)
    {
        $quiz = new Quiz([
            'type' => QuizType::Practice, 'access' => QuizAccess::Free, 'pass_mark' => 50, 'negative_mark' => 0,
            'randomize_questions' => false, 'randomize_options' => false, 'leaderboard_enabled' => false, 'is_published' => false,
            'course_id' => $request->integer('course') ?: null,
        ]);

        return view('admin.quizzes.form', $this->formData($quiz));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $quiz = new Quiz($data);
        $quiz->save();
        $this->log('quiz.created', $quiz, "Created quiz {$quiz->title}");

        return redirect()->route('admin.quizzes.questions.index', $quiz)->with('success', 'Quiz created. Now add questions.');
    }

    public function edit(Quiz $quiz)
    {
        return view('admin.quizzes.form', $this->formData($quiz));
    }

    public function update(Request $request, Quiz $quiz): RedirectResponse
    {
        $quiz->fill($this->validated($request, $quiz))->save();
        $this->log('quiz.updated', $quiz, "Updated quiz {$quiz->title}");

        return redirect()->route('admin.quizzes.edit', $quiz)->with('success', 'Quiz saved.');
    }

    public function destroy(Quiz $quiz): RedirectResponse
    {
        $quiz->delete(); // soft delete: past attempts stay reviewable
        $this->log('quiz.deleted', $quiz, "Deleted quiz {$quiz->title}");

        return redirect()->route('admin.quizzes.index')->with('success', 'Quiz deleted. Past attempts are kept.');
    }

    private function formData(Quiz $quiz): array
    {
        return [
            'quiz' => $quiz,
            'courses' => Course::orderBy('title')->pluck('title', 'id'),
            'modules' => Module::with('course:id,title')->orderBy('course_id')->orderBy('sort')->get()
                ->mapWithKeys(fn ($m) => [$m->id => $m->course->title.' / '.$m->title]),
        ];
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Quiz $quiz): array
    {
        $data = $request->validate([
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'module_id' => ['nullable', 'integer', 'exists:modules,id'],
            'price' => [Rule::requiredIf($request->input('access') === QuizAccess::Premium->value), 'nullable', 'numeric', 'min:0', 'max:1000000'],
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('quizzes', 'slug')->ignore($quiz?->id)],
            'description' => ['nullable', 'string', 'max:5000'],
            'type' => ['required', Rule::enum(QuizType::class)],
            'access' => ['required', Rule::enum(QuizAccess::class)],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'pass_mark' => ['required', 'numeric', 'min:0', 'max:100'],
            'negative_mark' => ['required', 'numeric', 'min:0', 'max:10'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'question_limit' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        if (empty($data['course_id'])) {
            $data['module_id'] = null; // a standalone quiz belongs to no course, so it has no module
        } elseif (! empty($data['module_id']) && ! Module::whereKey($data['module_id'])->where('course_id', $data['course_id'])->exists()) {
            throw ValidationException::withMessages(['module_id' => 'The module must belong to the selected course.']);
        }

        $slug = $data['slug'] ?? null;
        if (! $slug) {
            $base = Str::slug($data['title']) ?: 'quiz';
            $slug = $quiz?->slug ?? $base;
            $n = 2;
            while (Quiz::withTrashed()->where('slug', $slug)->when($quiz, fn ($q) => $q->where('id', '!=', $quiz->id))->exists()) {
                $slug = $base.'-'.$n++;
            }
        } elseif (Quiz::withTrashed()->where('slug', $slug)->when($quiz, fn ($q) => $q->where('id', '!=', $quiz->id))->exists()) {
            throw ValidationException::withMessages(['slug' => 'That slug is already used by another quiz (possibly a deleted one).']);
        }

        return [
            'course_id' => $data['course_id'] ?? null,
            'module_id' => $data['module_id'] ?? null,
            'price' => ($data['access'] === QuizAccess::Premium->value) ? ($data['price'] ?? null) : null,
            'title' => $data['title'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'type' => $data['type'],
            'access' => $data['access'],
            'duration_minutes' => $data['duration_minutes'] ?? null,
            'pass_mark' => $data['pass_mark'],
            'negative_mark' => $data['negative_mark'],
            'randomize_questions' => $request->boolean('randomize_questions'),
            'randomize_options' => $request->boolean('randomize_options'),
            'max_attempts' => $data['max_attempts'] ?? null,
            'question_limit' => $data['question_limit'] ?? null,
            'leaderboard_enabled' => $request->boolean('leaderboard_enabled'),
            'is_published' => $request->boolean('is_published'),
            'sort' => $data['sort'] ?? $quiz?->sort ?? 0,
        ];
    }
}
