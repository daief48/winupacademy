<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\Student\StudentStats;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, StudentStats $stats)
    {
        $user = $request->user();

        $owned = $stats->premiumCourses($user);
        $upgrade = $owned->isEmpty() ? Course::published()->orderBy('id')->first() : null;

        $progress = $owned->mapWithKeys(fn (Course $c) => [$c->id => $stats->courseProgress($user, $c)]);
        // Continue learning: the first owned course that still has an unfinished lesson.
        $continue = $owned->first(fn (Course $c) => $progress[$c->id]['next'] !== null);

        $recentAttempts = $user->quizAttempts()->with('quiz')->latest('id')->limit(5)->get();

        return view('dashboard.index', [
            'user' => $user,
            'owned' => $owned,
            'upgrade' => $upgrade,
            'progress' => $progress,
            'continue' => $continue,
            'recentAttempts' => $recentAttempts,
            'summary' => $stats->attemptSummary($user),
        ]);
    }
}
