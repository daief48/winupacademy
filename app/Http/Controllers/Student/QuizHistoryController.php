<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\Student\StudentStats;
use Illuminate\Http\Request;

class QuizHistoryController extends Controller
{
    public function index(Request $request, StudentStats $stats)
    {
        $user = $request->user();

        return view('dashboard.history', [
            // Scoped to the signed-in user only.
            'attempts' => $user->quizAttempts()->with('quiz')->latest('id')->paginate(15),
            'best' => $stats->bestScores($user),
        ]);
    }
}
