<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\Student\StudentStats;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function index(Request $request, StudentStats $stats)
    {
        $user = $request->user();
        $unlocked = $stats->premiumCourses($user)->isNotEmpty();

        return view('dashboard.analytics', [
            'unlocked' => $unlocked,
            'summary' => $stats->attemptSummary($user),
            'topics' => $unlocked ? $stats->topicAccuracy($user) : collect(),
            'modules' => $unlocked ? $stats->moduleAccuracy($user) : collect(),
            'upgrade' => $unlocked ? null : Course::published()->orderBy('id')->first(),
        ]);
    }
}
