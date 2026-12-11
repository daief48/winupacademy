<?php

namespace App\Http\Controllers\Admin;

use App\Models\Quiz;
use App\Services\Admin\QuizAnalytics;
use Illuminate\Http\Request;

class AnalyticsController extends AdminController
{
    public function index(Request $request)
    {
        $quiz = $request->integer('quiz') ? Quiz::withTrashed()->find($request->integer('quiz')) : null;

        return view('admin.analytics.index', [
            'overall' => QuizAnalytics::summary(),
            'perQuiz' => QuizAnalytics::perQuiz(),
            'quiz' => $quiz,
            'quizSummary' => $quiz ? QuizAnalytics::summary($quiz->id) : null,
            'hardest' => $quiz ? QuizAnalytics::hardestQuestions($quiz) : collect(),
            'topics' => QuizAnalytics::topicAccuracy($quiz),
            'quizzes' => Quiz::orderBy('title')->pluck('title', 'id'),
        ]);
    }
}
