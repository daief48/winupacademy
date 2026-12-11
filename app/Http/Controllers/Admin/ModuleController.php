<?php

namespace App\Http\Controllers\Admin;

use App\Models\Course;
use App\Models\Module;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ModuleController extends AdminController
{
    public function index(Course $course)
    {
        $modules = $course->modules()->withCount(['lessons', 'quizzes'])->get();

        return view('admin.modules.index', compact('course', 'modules'));
    }

    public function create(Course $course)
    {
        return view('admin.modules.form', ['course' => $course, 'module' => new Module(['sort' => ($course->modules()->max('sort') ?? 0) + 1])]);
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        $data = $this->validated($request);
        $data['sort'] ??= ($course->modules()->max('sort') ?? 0) + 1;
        $module = $course->modules()->create($data);
        $this->log('module.created', $module, "Created module {$module->title}");

        return redirect()->route('admin.courses.modules.index', $course)->with('success', 'Module created.');
    }

    public function edit(Module $module)
    {
        return view('admin.modules.form', ['course' => $module->course, 'module' => $module]);
    }

    public function update(Request $request, Module $module): RedirectResponse
    {
        $data = $this->validated($request);
        $data['sort'] ??= $module->sort;
        $module->update($data);
        $this->log('module.updated', $module, "Updated module {$module->title}");

        return redirect()->route('admin.courses.modules.index', $module->course_id)->with('success', 'Module saved.');
    }

    public function destroy(Module $module): RedirectResponse
    {
        if ($module->quizzes()->exists()) {
            return back()->with('error', 'Move or delete the quizzes attached to this module first.');
        }
        $courseId = $module->course_id;
        $module->delete();
        $this->log('module.deleted', null, "Deleted module {$module->title} (with its lessons)");

        return redirect()->route('admin.courses.modules.index', $courseId)->with('success', 'Module and its lessons deleted.');
    }

    public function reorder(Request $request, Course $course): RedirectResponse
    {
        $this->applyOrder($request, $course->modules()->getQuery()->reorder());

        return back()->with('success', 'Order saved.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);
    }
}
