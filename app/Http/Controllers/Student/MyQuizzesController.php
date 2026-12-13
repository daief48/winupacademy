<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\QuizAttempt;
use Illuminate\Http\Request;

/**
 * "My quizzes" — the signed-in buyer's home. Replaces the old student dashboard: it lists the paid
 * quizzes they own (via quiz_access) and their recent attempts, with links to start or review.
 */
class MyQuizzesController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $owned = $user->quizAccess()
            ->where('status', 'active')
            ->with('quiz')
            ->latest('granted_at')
            ->get()
            ->filter(fn ($access) => $access->quiz !== null)
            ->values();

        $attempts = QuizAttempt::query()
            ->where('user_id', $user->id)
            ->with('quiz')
            ->latest('id')
            ->limit(10)
            ->get()
            ->filter(fn ($attempt) => $attempt->quiz !== null)
            ->values();

        return view('dashboard.index', [
            'user' => $user,
            'owned' => $owned,
            'attempts' => $attempts,
        ]);
    }
}
