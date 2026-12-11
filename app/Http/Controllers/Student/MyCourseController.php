<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\AccessService;
use App\Services\Student\StudentStats;
use Illuminate\Http\Request;

class MyCourseController extends Controller
{
    public function index(Request $request, AccessService $access, StudentStats $stats)
    {
        $user = $request->user();
        $courses = Course::published()->withCount('lessons')->orderBy('id')->get()
            ->each(function (Course $course) use ($user, $access, $stats) {
                $course->setAttribute('is_premium', $access->hasPremium($user, $course));
                $course->setAttribute('progress', $course->is_premium ? $stats->courseProgress($user, $course) : null);
            });

        return view('dashboard.courses', ['courses' => $courses]);
    }

    public function show(Request $request, Course $course, AccessService $access, StudentStats $stats)
    {
        $user = $request->user();
        abort_unless($course->is_published || $user->isAdmin(), 404);

        $premium = $access->hasPremium($user, $course);
        $course->load(['modules.lessons', 'modules.quizzes' => fn ($q) => $q->where('is_published', true)]);
        $progress = $premium ? $stats->courseProgress($user, $course) : null;

        return view('dashboard.course', [
            'course' => $course,
            'premium' => $premium,
            'progress' => $progress,
            'completed' => $progress['completed_ids'] ?? [],
            'access' => $access,
            'user' => $user,
        ]);
    }
}
