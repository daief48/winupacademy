<?php

namespace App\Services\Student;

use App\Enums\AttemptStatus;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\AccessService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Read-only aggregates for the student area. */
class StudentStats
{
    public function __construct(private AccessService $access) {}

    /** Published courses the user may use premium features on (decided by AccessService). */
    public function premiumCourses(User $user): Collection
    {
        return Course::published()->orderBy('id')->get()
            ->filter(fn (Course $c) => $this->access->canUsePremiumFeatures($user, $c))->values();
    }

    /** Ordered lessons of a course (module sort, then lesson sort). */
    public function orderedLessons(Course $course): Collection
    {
        return Lesson::query()
            ->select('lessons.*')
            ->join('modules', 'modules.id', '=', 'lessons.module_id')
            ->where('modules.course_id', $course->id)
            ->orderBy('modules.sort')->orderBy('modules.id')->orderBy('lessons.sort')->orderBy('lessons.id')
            ->get();
    }

    /** @return array{total:int, done:int, percent:int, completed_ids:array<int,int>, next:?Lesson, lessons:Collection} */
    public function courseProgress(User $user, Course $course): array
    {
        $lessons = $this->orderedLessons($course);
        $completed = $user->progress()->whereIn('lesson_id', $lessons->pluck('id'))->pluck('lesson_id')->all();
        $total = $lessons->count();
        $done = count($completed);

        return [
            'total' => $total,
            'done' => $done,
            'percent' => $total > 0 ? (int) floor($done / $total * 100) : 0,
            'completed_ids' => $completed,
            'next' => $lessons->first(fn (Lesson $l) => ! in_array($l->id, $completed, true)),
            'lessons' => $lessons,
        ];
    }

    /** Submitted attempts of this user. */
    public function submittedAttempts(User $user)
    {
        return QuizAttempt::query()->where('user_id', $user->id)->where('status', AttemptStatus::Submitted);
    }

    /** @return array{attempts:int, average:?float, best:?float, passed:int} */
    public function attemptSummary(User $user): array
    {
        $row = $this->submittedAttempts($user)
            ->selectRaw('count(*) as n, avg(percentage) as avg_pct, max(percentage) as best_pct, sum(case when passed then 1 else 0 end) as passed_n')
            ->first();

        return [
            'attempts' => (int) $row->n,
            'average' => $row->n ? round((float) $row->avg_pct, 1) : null,
            'best' => $row->n ? round((float) $row->best_pct, 1) : null,
            'passed' => (int) $row->passed_n,
        ];
    }

    /** Best submitted percentage per quiz: [quiz_id => best]. */
    public function bestScores(User $user): Collection
    {
        return $this->submittedAttempts($user)
            ->selectRaw('quiz_id, max(percentage) as best')
            ->groupBy('quiz_id')->pluck('best', 'quiz_id')->map(fn ($v) => round((float) $v, 1));
    }

    /**
     * Accuracy per question topic, from answered questions of submitted attempts.
     * Soft-deleted questions are kept so history stays stable.
     *
     * @return Collection<int, array{label:string, answered:int, correct:int, percent:int}>
     */
    public function topicAccuracy(User $user): Collection
    {
        return $this->accuracyBy($user, 'questions.topic', 'General');
    }

    /** Accuracy per module of the quiz (quizzes without a module are grouped as "Course-wide"). */
    public function moduleAccuracy(User $user): Collection
    {
        return $this->accuracyBy($user, 'modules.title', 'Course-wide', true);
    }

    private function accuracyBy(User $user, string $column, string $fallback, bool $joinModules = false): Collection
    {
        $query = DB::table('quiz_responses')
            ->join('quiz_attempts', 'quiz_attempts.id', '=', 'quiz_responses.quiz_attempt_id')
            ->join('questions', 'questions.id', '=', 'quiz_responses.question_id')
            ->where('quiz_attempts.user_id', $user->id)
            ->where('quiz_attempts.status', AttemptStatus::Submitted->value)
            ->whereNotNull('quiz_responses.is_correct');

        if ($joinModules) {
            $query->join('quizzes', 'quizzes.id', '=', 'quiz_attempts.quiz_id')
                ->leftJoin('modules', 'modules.id', '=', 'quizzes.module_id');
        }

        return $query->selectRaw("$column as label, count(*) as answered, sum(case when quiz_responses.is_correct then 1 else 0 end) as correct")
            ->groupBy($column)->get()
            ->map(fn ($r) => [
                'label' => $r->label ?: $fallback,
                'answered' => (int) $r->answered,
                'correct' => (int) $r->correct,
                'percent' => $r->answered > 0 ? (int) round($r->correct / $r->answered * 100) : 0,
            ])
            ->sortBy('percent')->values();
    }
}
