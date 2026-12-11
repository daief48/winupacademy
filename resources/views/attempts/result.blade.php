@extends('layouts.app')
@section('title', 'Result: '.$quiz->title)

@section('content')
@php
    $pct = (float) $attempt->percentage;
    $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.') ?: '0';
    $expired = $attempt->status->value === 'expired';
    $seconds = $attempt->submitted_at ? max(0, $attempt->started_at->diffInSeconds($attempt->submitted_at)) : 0;
    $took = sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60);
    $total = max(1, $attempt->correct_count + $attempt->wrong_count + $attempt->skipped_count);
@endphp
<div class="container-page max-w-4xl py-8 sm:py-12">
    <a href="{{ route('quizzes.show', $quiz) }}" class="text-sm font-semibold text-brand-700 hover:underline">&larr; {{ $quiz->title }}</a>

    <div class="mt-4 overflow-hidden rounded-3xl bg-gradient-to-br from-navy-950 to-navy-800 p-6 text-white shadow-pop sm:p-10">
        <div class="flex flex-col items-center gap-6 sm:flex-row sm:gap-10">
            <div class="grid size-40 shrink-0 place-items-center rounded-full" style="background: conic-gradient(#1E90FF {{ $pct * 3.6 }}deg, rgba(255,255,255,.15) 0)" role="img" aria-label="Score {{ $fmt($pct) }} percent">
                <div class="grid size-32 place-items-center rounded-full bg-navy-900 text-center">
                    <div><p class="text-4xl font-extrabold tabular-nums">{{ $fmt($pct) }}%</p><p class="text-xs text-navy-200">{{ $fmt($attempt->score) }} / {{ $fmt($attempt->max_score) }}</p></div>
                </div>
            </div>
            <div class="text-center sm:text-left">
                <x-badge :variant="$attempt->passed ? 'success' : 'danger'" class="!text-sm">{{ $attempt->passed ? 'Passed' : 'Not passed yet' }}</x-badge>
                <h1 class="mt-3 text-2xl font-extrabold text-white sm:text-3xl">{{ $attempt->passed ? 'Well done!' : 'Keep practising' }}</h1>
                <p class="mt-1 text-navy-100">Pass mark {{ $fmt($quiz->pass_mark) }}%. @if ($expired) Time ran out, so your saved answers were scored. @else Finished in {{ $took }} minutes. @endif</p>
            </div>
        </div>
    </div>

    <dl class="mt-6 grid grid-cols-3 gap-3 text-center">
        <div class="rounded-2xl bg-white p-4 shadow-card ring-1 ring-slate-200/70"><dt class="text-xs font-medium text-slate-500">Correct</dt><dd class="mt-1 text-2xl font-extrabold text-emerald-600">{{ $attempt->correct_count }}</dd></div>
        <div class="rounded-2xl bg-white p-4 shadow-card ring-1 ring-slate-200/70"><dt class="text-xs font-medium text-slate-500">Wrong</dt><dd class="mt-1 text-2xl font-extrabold text-red-600">{{ $attempt->wrong_count }}</dd></div>
        <div class="rounded-2xl bg-white p-4 shadow-card ring-1 ring-slate-200/70"><dt class="text-xs font-medium text-slate-500">Skipped</dt><dd class="mt-1 text-2xl font-extrabold text-slate-600">{{ $attempt->skipped_count }}</dd></div>
    </dl>
    @if ((float) $quiz->negative_mark > 0 && $attempt->wrong_count > 0)
        <p class="mt-2 text-xs text-slate-500">Negative marking of {{ $fmt($quiz->negative_mark) }} per wrong answer was applied.</p>
    @endif

    <div class="mt-6 grid gap-6 md:grid-cols-2">
        @if ($premium)
            <x-card title="Topic breakdown" class="md:col-span-2">
                <ul class="space-y-4" role="list">
                    @foreach ($topics as $t)
                        <li>
                            <div class="flex items-center justify-between text-sm"><span class="font-semibold text-navy-900">{{ $t['topic'] }}</span><span class="text-slate-600">{{ $t['correct'] }}/{{ $t['total'] }} correct ({{ $t['percent'] }}%)</span></div>
                            <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-slate-100" role="img" aria-label="{{ $t['topic'] }}: {{ $t['percent'] }} percent correct"><div class="h-full rounded-full {{ $t['percent'] >= 70 ? 'bg-emerald-500' : ($t['percent'] >= 40 ? 'bg-amber-400' : 'bg-red-500') }}" style="width: {{ $t['percent'] }}%"></div></div>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-6 flex flex-wrap gap-2">
                    <x-button :href="route('attempts.review', $attempt)">Review all answers</x-button>
                    @if ($attempt->wrong_count > 0)<x-button :href="route('attempts.review', [$attempt, 'filter' => 'wrong'])" variant="outline">Only my wrong answers</x-button>@endif
                </div>
            </x-card>
        @else
            <div class="rounded-2xl border border-amber-300 bg-gradient-to-br from-gold-50 to-white p-6 md:col-span-2">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex gap-4">
                        <span class="grid size-12 shrink-0 place-items-center rounded-full bg-white text-gold-700 ring-1 ring-amber-300"><x-icon name="lock" class="size-6" /></span>
                        <div>
                            <h2 class="text-lg font-bold text-navy-900">Detailed review is premium</h2>
                            <p class="mt-1 text-sm text-slate-600">See which answers were right, the correct answers with explanations, and a topic-wise breakdown of your weak areas.</p>
                        </div>
                    </div>
                    @if ($quiz->course)<x-button :href="route('courses.show', $quiz->course)" size="lg" class="shrink-0">Unlock review</x-button>@endif
                </div>
            </div>
        @endif

        <x-card title="What next?" class="md:col-span-2">
            <div class="flex flex-wrap gap-2">
                @if ($canView && $decision->allowed)
                    <form method="POST" action="{{ route('quizzes.start', $quiz) }}">@csrf<x-button type="submit">Retake quiz</x-button></form>
                @endif
                <x-button :href="route('quizzes.index')" variant="outline">More quizzes</x-button>
                @if ($quiz->leaderboard_enabled && $canView)<x-button :href="route('quizzes.leaderboard', $quiz)" variant="outline">Leaderboard</x-button>@endif
                @auth<x-button :href="route('dashboard.history')" variant="ghost">My history</x-button>@endauth
            </div>
            @if ($canView && ! $decision->allowed && $decision->reason === 'limit_reached')
                <p class="mt-3 text-sm text-slate-600">{{ $decision->message }}</p>
            @endif
            @guest
                <p class="mt-4 rounded-lg bg-brand-50 p-3 text-sm text-brand-800">Create a free account to save this result and track your progress. <a class="font-semibold underline" href="{{ route('register') }}">Sign up</a> or <a class="font-semibold underline" href="{{ route('login') }}">sign in</a>; your attempt will be attached automatically.</p>
            @endguest
        </x-card>
    </div>
</div>
@endsection
