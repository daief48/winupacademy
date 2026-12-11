<?php

namespace App\Http\Controllers\Admin;

use App\Models\Lesson;
use App\Models\Module;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LessonController extends AdminController
{
    public function index(Module $module)
    {
        $module->load('course');
        $lessons = $module->lessons;

        return view('admin.lessons.index', compact('module', 'lessons'));
    }

    public function create(Module $module)
    {
        return view('admin.lessons.form', ['module' => $module->load('course'), 'lesson' => new Lesson(['sort' => ($module->lessons()->max('sort') ?? 0) + 1])]);
    }

    public function store(Request $request, Module $module): RedirectResponse
    {
        $data = $this->validated($request);
        $data['sort'] ??= ($module->lessons()->max('sort') ?? 0) + 1;
        $lesson = $module->lessons()->create($data);
        $this->log('lesson.created', $lesson, "Created lesson {$lesson->title}");

        return redirect()->route('admin.modules.lessons.index', $module)->with('success', 'Lesson created.');
    }

    public function edit(Lesson $lesson)
    {
        return view('admin.lessons.form', ['module' => $lesson->module->load('course'), 'lesson' => $lesson]);
    }

    public function update(Request $request, Lesson $lesson): RedirectResponse
    {
        $data = $this->validated($request);
        $data['sort'] ??= $lesson->sort;
        $lesson->update($data);
        $this->log('lesson.updated', $lesson, "Updated lesson {$lesson->title}");

        return redirect()->route('admin.modules.lessons.index', $lesson->module_id)->with('success', 'Lesson saved.');
    }

    public function destroy(Lesson $lesson): RedirectResponse
    {
        $moduleId = $lesson->module_id;
        $lesson->delete();
        $this->log('lesson.deleted', null, "Deleted lesson {$lesson->title}");

        return redirect()->route('admin.modules.lessons.index', $moduleId)->with('success', 'Lesson deleted.');
    }

    public function reorder(Request $request, Module $module): RedirectResponse
    {
        $this->applyOrder($request, $module->lessons()->getQuery()->reorder());

        return back()->with('success', 'Order saved.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'content' => ['nullable', 'string', 'max:100000'],
            'video_url' => ['nullable', 'string', 'max:500', 'url:https,http'],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);
        $data['is_preview'] = $request->boolean('is_preview');

        return $data;
    }
}
