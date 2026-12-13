<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttemptStatus;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\Admin\CsvExport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AttemptController extends AdminController
{
    public function index(Request $request)
    {
        $attempts = $this->filtered($request)->with(['quiz:id,title', 'user:id,name,email'])
            ->latest('id')->paginate(self::PER_PAGE)->withQueryString();

        return view('admin.attempts.index', [
            'attempts' => $attempts,
            'quizzes' => Quiz::withTrashed()->orderBy('title')->pluck('title', 'id'),
        ]);
    }

    public function export(Request $request)
    {
        $query = $this->filtered($request)->with(['quiz:id,title', 'user:id,name,email'])->latest('id');

        $rows = (function () use ($query) {
            foreach ($query->lazyById(500) as $a) {
                yield [
                    $a->uuid, $a->quiz?->title, $a->user?->name ?? $a->guest_name ?? 'Guest', $a->user?->email ?? $a->guest_email, $a->guest_phone, $a->status->value,
                    $a->started_at?->toDateTimeString(), $a->submitted_at?->toDateTimeString(),
                    $a->score, $a->max_score, $a->percentage, $a->correct_count, $a->wrong_count, $a->skipped_count,
                    $a->passed === null ? '' : ($a->passed ? 'yes' : 'no'),
                ];
            }
        })();

        $this->log('attempts.exported', null, 'Exported quiz attempts to CSV');

        return CsvExport::download('attempts-'.now()->format('Ymd-His').'.csv', [
            'attempt', 'quiz', 'taker', 'email', 'phone', 'status', 'started_at', 'submitted_at', 'score', 'max_score', 'percentage', 'correct', 'wrong', 'skipped', 'passed',
        ], $rows);
    }

    public function show(QuizAttempt $attempt)
    {
        $attempt->load(['quiz', 'user:id,name,email', 'responses']);
        $responses = $attempt->responses->keyBy('question_id');
        $order = collect($attempt->question_order ?? []);

        $questionIds = $order->pluck('question_id')->merge($responses->keys())->unique()->all();
        $questions = Question::withTrashed()->with(['options' => fn ($q) => $q->withTrashed()])->whereIn('id', $questionIds)->get()->keyBy('id');

        $rows = collect($questionIds)->map(function ($id) use ($questions, $responses) {
            $question = $questions->get($id);
            $response = $responses->get($id);
            $selected = collect($response?->selected_option_ids ?? [])->map(fn ($i) => (int) $i);

            return $question ? [
                'question' => $question,
                'response' => $response,
                'selected' => $selected->all(),
                'correct' => $question->options->where('is_correct', true)->pluck('id')->all(),
            ] : null;
        })->filter()->values();

        return view('admin.attempts.show', compact('attempt', 'rows'));
    }

    private function filtered(Request $request): Builder
    {
        return QuizAttempt::query()
            ->when($request->integer('quiz'), fn ($q, $id) => $q->where('quiz_id', $id))
            ->when(AttemptStatus::tryFrom((string) $request->query('status')), fn ($q, $s) => $q->where('status', $s->value))
            ->when($request->query('result') === 'passed', fn ($q) => $q->where('passed', true))
            ->when($request->query('result') === 'failed', fn ($q) => $q->where('status', 'submitted')->where('passed', false))
            ->when($request->query('who') === 'guest', fn ($q) => $q->whereNull('user_id'))
            ->when($request->string('q')->trim()->value(), function ($q, $term) {
                $like = $this->like($term);
                $q->whereHas('user', fn ($u) => $u->where('email', 'like', $like)->orWhere('name', 'like', $like));
            });
    }
}
