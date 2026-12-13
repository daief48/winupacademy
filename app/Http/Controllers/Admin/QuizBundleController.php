<?php

namespace App\Http\Controllers\Admin;

use App\Enums\QuizAccess;
use App\Models\Quiz;
use App\Models\QuizBundle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class QuizBundleController extends AdminController
{
    public function index(Request $request)
    {
        $bundles = QuizBundle::query()->withCount('quizzes')
            ->when($request->string('q')->trim()->value(), fn ($q, $term) => $q->where('title', 'like', $this->like($term)))
            ->orderBy('sort')->orderBy('id')->paginate(self::PER_PAGE)->withQueryString();

        return view('admin.bundles.index', ['bundles' => $bundles]);
    }

    public function create()
    {
        return view('admin.bundles.form', $this->formData(new QuizBundle(['is_published' => false, 'price' => 0, 'sort' => 0])));
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $quizIds] = $this->validated($request, null);
        $bundle = new QuizBundle($data);
        $bundle->save();
        $bundle->quizzes()->sync($quizIds);
        $this->log('bundle.created', $bundle, "Created package {$bundle->title}");

        return redirect()->route('admin.bundles.edit', $bundle)->with('success', 'Package created.');
    }

    public function edit(QuizBundle $bundle)
    {
        return view('admin.bundles.form', $this->formData($bundle));
    }

    public function update(Request $request, QuizBundle $bundle): RedirectResponse
    {
        [$data, $quizIds] = $this->validated($request, $bundle);
        $bundle->fill($data)->save();
        $bundle->quizzes()->sync($quizIds);
        $this->log('bundle.updated', $bundle, "Updated package {$bundle->title}");

        return redirect()->route('admin.bundles.edit', $bundle)->with('success', 'Package saved.');
    }

    public function destroy(QuizBundle $bundle): RedirectResponse
    {
        $bundle->delete(); // soft delete; past orders keep their reference
        $this->log('bundle.deleted', $bundle, "Deleted package {$bundle->title}");

        return redirect()->route('admin.bundles.index')->with('success', 'Package deleted.');
    }

    private function formData(QuizBundle $bundle): array
    {
        return [
            'bundle' => $bundle,
            'quizzes' => Quiz::query()->where('access', QuizAccess::Premium)->orderBy('title')->get(['id', 'title']),
            'selected' => $bundle->exists ? $bundle->quizzes()->pluck('quizzes.id')->all() : [],
        ];
    }

    /** @return array{0: array<string, mixed>, 1: list<int>} */
    private function validated(Request $request, ?QuizBundle $bundle): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('quiz_bundles', 'slug')->ignore($bundle?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'quizzes' => ['required', 'array', 'min:1'],
            'quizzes.*' => ['integer', Rule::exists('quizzes', 'id')->where('access', QuizAccess::Premium->value)],
        ]);

        $slug = $data['slug'] ?? null;
        if (! $slug) {
            $base = Str::slug($data['title']) ?: 'package';
            $slug = $bundle?->slug ?? $base;
            $n = 2;
            while (QuizBundle::withTrashed()->where('slug', $slug)->when($bundle, fn ($q) => $q->where('id', '!=', $bundle->id))->exists()) {
                $slug = $base.'-'.$n++;
            }
        }

        return [[
            'title' => $data['title'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'is_published' => $request->boolean('is_published'),
            'sort' => $data['sort'] ?? $bundle?->sort ?? 0,
        ], array_map('intval', $data['quizzes'])];
    }
}
