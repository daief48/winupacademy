<?php

namespace App\Http\Controllers\Admin;

use App\Models\Course;
use App\Models\Quiz;
use App\Services\Admin\FileUploader;
use App\Services\Admin\ImageUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CourseController extends AdminController
{
    public function index(Request $request)
    {
        $courses = Course::query()
            ->withCount(['modules', 'lessons', 'enrollments as active_enrollments_count' => fn ($q) => $q->where('status', 'active')])
            ->when($request->string('q')->trim()->value(), fn ($q, $term) => $q->where('title', 'like', $this->like($term)))
            ->when($request->query('status') === 'published', fn ($q) => $q->where('is_published', true))
            ->when($request->query('status') === 'draft', fn ($q) => $q->where('is_published', false))
            ->latest('id')->paginate(self::PER_PAGE)->withQueryString();

        return view('admin.courses.index', compact('courses'));
    }

    public function create()
    {
        return view('admin.courses.form', ['course' => new Course(['is_published' => false])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $course = new Course($data);
        $course->save();
        $this->log('course.created', $course, "Created course {$course->title}");

        return redirect()->route('admin.courses.edit', $course)->with('success', 'Course created. Add modules and lessons next.');
    }

    public function edit(Course $course)
    {
        return view('admin.courses.form', compact('course'));
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $old = $course->thumbnail;
        $course->fill($this->validated($request, $course))->save();
        if ($old && $old !== $course->thumbnail) {
            ImageUploader::delete($old);
        }
        $this->log('course.updated', $course, "Updated course {$course->title}");

        return redirect()->route('admin.courses.edit', $course)->with('success', 'Course saved.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        if ($course->orders()->exists() || $course->enrollments()->exists() || Quiz::withTrashed()->where('course_id', $course->id)->exists()) {
            return back()->with('error', 'This course has orders, enrolments or quizzes, so it cannot be deleted. Unpublish it instead.');
        }
        ImageUploader::delete($course->thumbnail);
        $course->delete();
        $this->log('course.deleted', null, "Deleted course {$course->title}");

        return redirect()->route('admin.courses.index')->with('success', 'Course deleted.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Course $course): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('courses', 'slug')->ignore($course?->id)],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'duration_label' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:20000'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'discount_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'discount_ends_at' => ['nullable', 'date'],
            'outcomes_text' => ['nullable', 'string', 'max:5000'],
            'benefits_text' => ['nullable', 'string', 'max:5000'],
            'is_published' => ['sometimes', 'boolean'],
            'thumbnail' => ['nullable', ...ImageUploader::RULES],
            'remove_thumbnail' => ['sometimes', 'boolean'],
            'brochure' => ['nullable', ...FileUploader::PDF_RULES],
            'remove_brochure' => ['sometimes', 'boolean'],
        ]);

        $slug = $data['slug'] ?? null;
        if (! $slug) {
            $base = Str::slug($data['title']) ?: 'course';
            $slug = $course?->slug ?? $base;
            $n = 2;
            while (Course::where('slug', $slug)->when($course, fn ($q) => $q->where('id', '!=', $course->id))->exists()) {
                $slug = $base.'-'.$n++;
            }
        }

        $thumbnail = $course?->thumbnail;
        if ($request->hasFile('thumbnail')) {
            $thumbnail = ImageUploader::store($request->file('thumbnail'), 'courses');
        } elseif ($request->boolean('remove_thumbnail')) {
            $thumbnail = null;
        }

        $brochure = $course?->brochure;
        if ($request->hasFile('brochure')) {
            FileUploader::delete($course?->brochure);
            $brochure = FileUploader::storePdf($request->file('brochure'), 'course-docs');
        } elseif ($request->boolean('remove_brochure')) {
            FileUploader::delete($course?->brochure);
            $brochure = null;
        }

        return [
            'title' => $data['title'],
            'slug' => $slug,
            'subtitle' => $data['subtitle'] ?? null,
            'duration_label' => $data['duration_label'] ?? null,
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'discount_price' => $data['discount_price'] ?? null,
            'discount_ends_at' => ($data['discount_price'] ?? null) !== null ? ($data['discount_ends_at'] ?? null) : null,
            'outcomes' => $this->lines($data['outcomes_text'] ?? null),
            'benefits' => $this->lines($data['benefits_text'] ?? null),
            'is_published' => $request->boolean('is_published'),
            'thumbnail' => $thumbnail,
            'brochure' => $brochure,
        ];
    }
}
