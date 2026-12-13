<?php

namespace App\Http\Controllers\Quiz;

use App\Http\Controllers\Controller;
use App\Http\Requests\Quiz\SaveAnswerRequest;
use App\Models\AnswerOption;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\AccessService;
use App\Services\Quiz\AttemptClosedException;
use App\Services\Quiz\AttemptReviewService;
use App\Services\Quiz\AttemptService;
use App\Support\GuestToken;
use Illuminate\Http\Request;

class AttemptController extends Controller
{
    public function __construct(
        private AccessService $access,
        private AttemptService $attempts,
        private AttemptReviewService $review,
    ) {}

    /** The "begin" page: for a guest on a free quiz it carries the name/phone lead gate. */
    public function startForm(Request $request, Quiz $quiz)
    {
        abort_unless($this->access->quizIsLive($quiz) || $request->user()?->isAdmin(), 404);

        $user = $request->user();

        // Guests cannot take a paid quiz; send them to the quiz page (which shows the buy CTA).
        if (! $user && ! $quiz->isFree()) {
            return redirect()->route('quizzes.show', $quiz);
        }

        $decision = $this->access->attemptDecision($user, $quiz, $user ? null : GuestToken::peek());

        if ($decision->reason === 'in_progress' && $decision->resumable) {
            return redirect()->route('attempts.show', $decision->resumable);
        }
        if (! $decision->allowed) {
            return redirect()->route('quizzes.show', $quiz)
                ->with($decision->reason === 'unavailable' ? 'error' : 'warning', $decision->message ?: 'You cannot start this quiz right now.');
        }

        return view('quizzes.start', [
            'quiz' => $quiz,
            'needsLead' => ! $user && $quiz->isFree(),
        ]);
    }

    public function start(Request $request, Quiz $quiz)
    {
        abort_unless($quiz->is_published || $request->user()?->isAdmin(), 404);

        $user = $request->user();

        // Free quizzes are taken without an account, but the taker must leave a name + phone (email optional).
        $lead = null;
        if (! $user && $quiz->isFree()) {
            $lead = $request->validate([
                'name' => ['required', 'string', 'max:120'],
                'phone' => ['required', 'string', 'max:20', 'regex:/^(?:\+?88)?01[3-9]\d{8}$/'],
                'email' => ['nullable', 'email', 'max:190'],
            ], [
                'phone.regex' => 'Enter a valid Bangladeshi mobile number, e.g. 01712345678.',
            ]);
        }

        $outcome = $this->attempts->start($user, $quiz, $user ? null : GuestToken::current());
        $decision = $outcome->decision;

        if ($outcome->attempt) {
            if ($lead && $outcome->created) {
                $outcome->attempt->forceFill([
                    'guest_name' => $lead['name'],
                    'guest_phone' => $lead['phone'],
                    'guest_email' => $lead['email'] ?? null,
                ])->save();
            }

            return redirect()->route('attempts.show', $outcome->attempt)
                ->with($outcome->created ? 'success' : 'info', $outcome->created ? ($quiz->duration_minutes ? 'Good luck! Your timer has started.' : 'Good luck!') : 'Welcome back. You can continue your attempt.');
        }

        if ($decision->reason === 'unavailable') {
            abort(404);
        }

        return redirect()->route('quizzes.show', $quiz)->with('error', $decision->message ?: 'You cannot start this quiz right now.');
    }

    public function show(Request $request, QuizAttempt $attempt)
    {
        $this->authorizeAttempt($request, $attempt);

        if (! $attempt->isInProgress()) {
            return redirect()->route('attempts.result', $attempt);
        }
        if ($this->attempts->pastGrace($attempt)) {
            $this->attempts->finalise($attempt, true);

            return redirect()->route('attempts.result', $attempt)->with('warning', 'Time ran out. Your saved answers were scored.');
        }

        $attempt->loadMissing('quiz.course');
        if (! $this->access->canViewQuiz($request->user(), $attempt->quiz)) {
            return redirect()->route('quizzes.show', $attempt->quiz)->with('error', 'This quiz is no longer available to you.');
        }

        $order = collect($attempt->question_order);
        $ids = $order->pluck('question_id')->all();
        // Explicit arrays only: correctness and explanations are never put on the page.
        $questions = Question::withTrashed()->whereIn('id', $ids)->get(['id', 'type', 'text', 'marks'])->keyBy('id');
        $options = AnswerOption::withTrashed()->whereIn('question_id', $ids)->get(['id', 'question_id', 'text'])->keyBy('id');

        $items = $order->map(function ($entry) use ($questions, $options) {
            $q = $questions->get($entry['question_id']);

            return $q ? [
                'id' => $q->id,
                'type' => $q->type->value,
                'text' => $q->text,
                'marks' => rtrim(rtrim((string) $q->marks, '0'), '.'),
                'options' => collect($entry['option_ids'])->map(fn ($id) => $options->get($id))->filter()
                    ->map(fn ($o) => ['id' => $o->id, 'text' => $o->text])->values()->all(),
            ] : null;
        })->filter()->values()->all();

        $answers = $attempt->responses()->get(['question_id', 'selected_option_ids'])
            ->mapWithKeys(fn ($r) => [$r->question_id => array_map('intval', $r->selected_option_ids ?? [])])->all();

        return view('attempts.take', [
            'attempt' => $attempt,
            'quiz' => $attempt->quiz,
            'items' => $items,
            'answers' => (object) $answers,
            'remaining' => $this->attempts->remainingSeconds($attempt),
        ]);
    }

    public function answer(SaveAnswerRequest $request, QuizAttempt $attempt)
    {
        $this->authorizeAttempt($request, $attempt);
        $attempt->loadMissing('quiz.course');
        abort_unless($this->access->canViewQuiz($request->user(), $attempt->quiz), 403);

        try {
            $this->attempts->saveAnswer(
                $attempt,
                (int) $request->validated('question_id'),
                array_map('intval', $request->validated('option_ids')),
            );
        } catch (AttemptClosedException) {
            $this->attempts->finalise($attempt->refresh(), true);

            return response()->json(['closed' => true, 'redirect' => route('attempts.result', $attempt)], 409);
        }

        return response()->json([
            'saved' => true,
            'answered' => $attempt->responses()->count(),
            'remaining' => $this->attempts->remainingSeconds($attempt),
        ]);
    }

    public function submit(Request $request, QuizAttempt $attempt)
    {
        $this->authorizeAttempt($request, $attempt);

        $wasOpen = $attempt->isInProgress();
        $done = $this->attempts->finalise($attempt);

        return redirect()->route('attempts.result', $done)
            ->with($wasOpen ? ($done->status->value === 'expired' ? 'warning' : 'success') : 'info',
                $wasOpen ? ($done->status->value === 'expired' ? 'Time ran out. Your saved answers were scored.' : 'Quiz submitted.') : 'This attempt was already submitted.');
    }

    public function result(Request $request, QuizAttempt $attempt)
    {
        $this->authorizeAttempt($request, $attempt);

        if ($attempt->isInProgress()) {
            if (! $this->attempts->pastGrace($attempt)) {
                return redirect()->route('attempts.show', $attempt);
            }
            $attempt = $this->attempts->finalise($attempt, true);
        }

        $attempt->load('quiz.course');
        $quiz = $attempt->quiz;
        $premium = $this->access->canUseQuizPremiumFeatures($request->user(), $quiz);

        $topics = [];
        if ($premium) {
            $topics = $this->review->topics($this->review->items($attempt));
        }

        $decision = $this->access->attemptDecision($request->user(), $quiz, $request->user() ? null : GuestToken::peek());

        return view('attempts.result', [
            'attempt' => $attempt,
            'quiz' => $quiz,
            'premium' => $premium,
            'topics' => $topics,
            'decision' => $decision,
            'canView' => $this->access->canViewQuiz($request->user(), $quiz),
        ]);
    }

    /**
     * Detailed result PDF — available to whoever owns the attempt (user or guest via cookie token),
     * including free-quiz takers. Not premium-gated, unlike the on-screen review.
     */
    public function pdf(Request $request, QuizAttempt $attempt)
    {
        $this->authorizeAttempt($request, $attempt);

        if ($attempt->isInProgress()) {
            if (! $this->attempts->pastGrace($attempt)) {
                return redirect()->route('attempts.show', $attempt);
            }
            $attempt = $this->attempts->finalise($attempt, true);
        }

        $attempt->load('quiz');
        $items = $this->review->items($attempt);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('attempts.pdf', [
            'attempt' => $attempt,
            'quiz' => $attempt->quiz,
            'items' => $items,
            'takerName' => $attempt->user?->name ?? $attempt->guest_name ?? 'Guest',
            'brandName' => \App\Models\Setting::get('brand.name') ?: config('app.name', 'WinUp Academy'),
        ])->setPaper('a4');

        return $pdf->download(\Illuminate\Support\Str::slug($attempt->quiz->title ?: 'quiz').'-result.pdf');
    }

    public function review(Request $request, QuizAttempt $attempt)
    {
        $this->authorizeAttempt($request, $attempt);

        if ($attempt->isInProgress()) {
            return redirect()->route('attempts.show', $attempt);
        }

        $attempt->load('quiz.course');
        $quiz = $attempt->quiz;
        if (! $this->access->canUseQuizPremiumFeatures($request->user(), $quiz)) {
            return redirect()->route('attempts.result', $attempt)
                ->with('warning', 'Detailed answer review is a premium feature.');
        }

        $filter = in_array($request->query('filter'), ['wrong', 'skipped'], true) ? $request->query('filter') : 'all';
        $all = $this->review->items($attempt);
        $items = $filter === 'all' ? $all : array_values(array_filter($all, fn ($i) => $i['status'] === $filter));

        return view('attempts.review', [
            'attempt' => $attempt,
            'quiz' => $quiz,
            'items' => $items,
            'filter' => $filter,
            'counts' => ['all' => count($all), 'wrong' => $attempt->wrong_count, 'skipped' => $attempt->skipped_count],
        ]);
    }

    /** Owner only (user, or guest cookie token). Strangers get a 404 so attempt ids are not confirmable. */
    private function authorizeAttempt(Request $request, QuizAttempt $attempt): void
    {
        abort_unless($this->access->canAccessAttempt($request->user(), $attempt, GuestToken::peek()), 404);
    }
}
