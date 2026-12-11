<?php

namespace App\Http\Controllers\Quiz;

use App\Enums\AttemptStatus;
use App\Enums\QuizAccess;
use App\Enums\QuizType;
use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\AccessService;
use App\Services\Quiz\AttemptService;
use App\Support\GuestToken;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    public function __construct(private AccessService $access, private AttemptService $attempts) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $access = QuizAccess::tryFrom((string) $request->query('access'));
        $type = QuizType::tryFrom((string) $request->query('type'));

        $quizzes = Quiz::query()->published()
            ->with('course:id,slug,title')
            ->withCount(['activeQuestions as questions_count'])
            ->when($access, fn ($q) => $q->where('access', $access))
            ->when($type, fn ($q) => $q->where('type', $type))
            ->orderBy('course_id')->orderBy('sort')->orderBy('id')
            ->get();

        $premiumCourses = $quizzes->pluck('course')->unique('id')
            ->filter(fn ($course) => $this->access->hasPremium($user, $course))->pluck('id')->all();

        return view('quizzes.index', [
            'quizzes' => $quizzes,
            'premiumCourses' => $premiumCourses,
            'access' => $access,
            'type' => $type,
        ]);
    }

    public function show(Request $request, Quiz $quiz)
    {
        $user = $request->user();
        abort_unless($this->visible($quiz, $user), 404);
        $quiz->load('course');

        $token = GuestToken::peek();
        $canView = $this->access->canViewQuiz($user, $quiz);
        $premium = $this->access->hasPremium($user, $quiz->course);

        $decision = $canView ? $this->access->attemptDecision($user, $quiz, $token) : null;
        $limit = $canView ? $this->access->attemptLimit($user, $quiz) : null;
        $past = $canView
            ? $this->attempts->attemptsFor($user, $quiz, $token)
                ->where('status', '!=', AttemptStatus::InProgress)->latest('id')->limit(10)->get()
            : collect();
        $used = $canView ? $this->attempts->attemptsFor($user, $quiz, $token)->count() : 0;

        return view('quizzes.show', [
            'quiz' => $quiz,
            'questionCount' => $this->questionCount($quiz),
            'canView' => $canView,
            'premium' => $premium,
            'decision' => $decision,
            'limit' => $limit,
            'used' => $used,
            'past' => $past,
        ]);
    }

    public function leaderboard(Request $request, Quiz $quiz)
    {
        $user = $request->user();
        abort_unless($quiz->leaderboard_enabled && $this->visible($quiz, $user), 404);
        $quiz->load('course');

        if (! $this->access->canViewQuiz($user, $quiz)) {
            return redirect()->route('quizzes.show', $quiz)->with('warning', 'The leaderboard of a premium quiz is available to enrolled students.');
        }

        // Best submitted attempt per signed-in user (highest percentage, then score, then earliest).
        $best = QuizAttempt::query()
            ->where('quiz_id', $quiz->id)->whereNotNull('user_id')
            ->where('status', AttemptStatus::Submitted)
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->with('user:id,name')
            ->orderByDesc('percentage')->orderByDesc('score')->orderBy('submitted_at')->orderBy('id')
            ->get()->unique('user_id')->take(20)->values();

        $rows = $best->map(fn (QuizAttempt $a) => [
            'name' => self::publicName($a->user->name),
            'percentage' => $a->percentage,
            'score' => $a->score,
            'max_score' => $a->max_score,
            'mine' => $user && $a->user_id === $user->id,
        ]);

        return view('quizzes.leaderboard', ['quiz' => $quiz, 'rows' => $rows]);
    }

    /** "Jubair Islam Daief" -> "Jubair D."; a single name stays as is. Never an email. */
    public static function publicName(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($parts === []) {
            return 'Student';
        }
        $first = mb_substr($parts[0], 0, 20);
        if (count($parts) === 1) {
            return $first;
        }

        return $first.' '.mb_strtoupper(mb_substr($parts[count($parts) - 1], 0, 1)).'.';
    }

    private function visible(Quiz $quiz, $user): bool
    {
        if ($user?->isAdmin()) {
            return true;
        }

        return $quiz->is_published && (bool) $quiz->course?->is_published;
    }

    private function questionCount(Quiz $quiz): int
    {
        $count = $quiz->activeQuestions()->count();

        return $quiz->question_limit ? min($count, $quiz->question_limit) : $count;
    }
}
