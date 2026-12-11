<?php

namespace App\Services\Admin;

use App\Models\Quiz;
use Illuminate\Support\Facades\DB;

/** Read-only aggregate queries over submitted attempts (portable across MySQL and SQLite). */
class QuizAnalytics
{
    /** @return array{attempts: int, average: float, pass_rate: float, passed: int} */
    public static function summary(?int $quizId = null): array
    {
        $row = DB::table('quiz_attempts')->where('status', 'submitted')
            ->when($quizId, fn ($q) => $q->where('quiz_id', $quizId))
            ->selectRaw('COUNT(*) as attempts, AVG(percentage) as average, SUM(CASE WHEN passed = 1 THEN 1 ELSE 0 END) as passed')
            ->first();

        $attempts = (int) ($row->attempts ?? 0);
        $passed = (int) ($row->passed ?? 0);

        return [
            'attempts' => $attempts,
            'average' => round((float) ($row->average ?? 0), 1),
            'passed' => $passed,
            'pass_rate' => $attempts ? round($passed / $attempts * 100, 1) : 0.0,
        ];
    }

    /** One row per quiz with attempts, average and pass rate. */
    public static function perQuiz()
    {
        return DB::table('quizzes')->leftJoin('quiz_attempts', function ($j) {
            $j->on('quiz_attempts.quiz_id', '=', 'quizzes.id')->where('quiz_attempts.status', '=', 'submitted');
        })->whereNull('quizzes.deleted_at')
            ->groupBy('quizzes.id', 'quizzes.title')
            ->selectRaw('quizzes.id, quizzes.title, COUNT(quiz_attempts.id) as attempts, AVG(quiz_attempts.percentage) as average, SUM(CASE WHEN quiz_attempts.passed = 1 THEN 1 ELSE 0 END) as passed')
            ->orderByDesc('attempts')->orderBy('quizzes.title')->get()
            ->map(function ($r) {
                $r->attempts = (int) $r->attempts;
                $r->average = round((float) $r->average, 1);
                $r->pass_rate = $r->attempts ? round((int) $r->passed / $r->attempts * 100, 1) : 0.0;

                return $r;
            });
    }

    /** Questions ranked by share of wrong answers among answered responses. */
    public static function hardestQuestions(Quiz $quiz, int $limit = 10)
    {
        return DB::table('quiz_responses')
            ->join('quiz_attempts', 'quiz_attempts.id', '=', 'quiz_responses.quiz_attempt_id')
            ->join('questions', 'questions.id', '=', 'quiz_responses.question_id')
            ->where('quiz_attempts.quiz_id', $quiz->id)->where('quiz_attempts.status', 'submitted')
            ->whereNotNull('quiz_responses.is_correct')
            ->groupBy('questions.id', 'questions.text', 'questions.topic')
            ->selectRaw('questions.id, questions.text, questions.topic, COUNT(*) as answered, SUM(CASE WHEN quiz_responses.is_correct = 1 THEN 0 ELSE 1 END) as wrong')
            ->get()
            ->map(function ($r) {
                $r->answered = (int) $r->answered;
                $r->wrong = (int) $r->wrong;
                $r->wrong_rate = $r->answered ? round($r->wrong / $r->answered * 100, 1) : 0.0;

                return $r;
            })
            ->sortByDesc('wrong_rate')->values()->take($limit);
    }

    /** Accuracy per topic across answered responses. */
    public static function topicAccuracy(?Quiz $quiz = null)
    {
        return DB::table('quiz_responses')
            ->join('quiz_attempts', 'quiz_attempts.id', '=', 'quiz_responses.quiz_attempt_id')
            ->join('questions', 'questions.id', '=', 'quiz_responses.question_id')
            ->where('quiz_attempts.status', 'submitted')
            ->when($quiz, fn ($q) => $q->where('quiz_attempts.quiz_id', $quiz->id))
            ->whereNotNull('quiz_responses.is_correct')
            ->groupBy('questions.topic')
            ->selectRaw('questions.topic, COUNT(*) as answered, SUM(CASE WHEN quiz_responses.is_correct = 1 THEN 1 ELSE 0 END) as correct')
            ->get()
            ->map(function ($r) {
                $r->topic = $r->topic ?: 'Uncategorised';
                $r->answered = (int) $r->answered;
                $r->accuracy = $r->answered ? round((int) $r->correct / $r->answered * 100, 1) : 0.0;

                return $r;
            })
            ->sortBy('accuracy')->values();
    }
}
