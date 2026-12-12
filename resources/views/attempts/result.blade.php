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
    $ringPct = max(0, min(100, $pct));
@endphp
<div class="container-page max-w-4xl py-8 sm:py-12">
    <a href="{{ route('quizzes.show', $quiz) }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-brand-700 hover:underline">&larr; {{ $quiz->title }}</a>

    <section class="on-dark bg-aurora relative mt-2 overflow-hidden rounded-[2rem] p-6 text-white shadow-lift sm:p-10" aria-labelledby="result-h">
        <x-aurora :grid="true" :blobs="false" :noise="true" />
        <div class="relative flex flex-col items-center gap-6 sm:flex-row sm:gap-10">
            <div class="relative grid size-44 shrink-0 place-items-center" role="img" aria-label="Score {{ $fmt($pct) }} percent">
                <svg viewBox="0 0 36 36" class="st-ring size-full -rotate-90" aria-hidden="true">
                    <circle cx="18" cy="18" r="15.5" fill="none" stroke="rgba(255,255,255,.16)" stroke-width="3"/>
                    <circle cx="18" cy="18" r="15.5" fill="none" stroke="{{ $attempt->passed ? '#34d399' : '#fbbf24' }}" stroke-width="3" stroke-linecap="round" pathLength="100" stroke-dasharray="{{ $ringPct }} 100"/>
                </svg>
                <div class="absolute text-center"><p class="text-4xl font-extrabold tabular-nums">{{ $fmt($pct) }}%</p><p class="text-xs text-slate-300">{{ $fmt($attempt->score) }} / {{ $fmt($attempt->max_score) }}</p></div>
            </div>
            <div class="text-center sm:text-left">
                <x-badge :variant="$attempt->passed ? 'success' : 'warning'" class="!text-sm"><x-icon :name="$attempt->passed ? 'check' : 'info'" class="size-4" />{{ $attempt->passed ? 'Passed' : 'Not passed yet' }}</x-badge>
                <h1 id="result-h" class="mt-3 text-3xl font-extrabold text-white sm:text-4xl">{{ $attempt->passed ? 'Well done!' : 'Keep practising' }}</h1>
                <p class="mt-2 text-slate-300">Pass mark {{ $fmt($quiz->pass_mark) }}%. @if ($expired) Time ran out, so your saved answers were scored. @else Finished in {{ $took }} minutes. @endif</p>
            </div>
        </div>
    </section>

    <dl class="mt-6 grid grid-cols-3 gap-3 text-center sm:gap-4">
        @foreach ([['Correct', $attempt->correct_count, 'check', 'text-emerald-800 bg-emerald-50 ring-emerald-200'], ['Wrong', $attempt->wrong_count, 'x', 'text-red-800 bg-red-50 ring-red-200'], ['Skipped', $attempt->skipped_count, 'clock', 'text-slate-700 bg-slate-100 ring-slate-200']] as [$lab, $val, $ic, $tone])
            <div class="rounded-3xl border border-line bg-white p-4 shadow-card sm:p-5">
                <span class="mx-auto grid size-9 place-items-center rounded-full ring-1 ring-inset {{ $tone }}"><x-icon :name="$ic" class="size-5" /></span>
                <dt class="mt-2 text-xs font-semibold text-slate-600 sm:text-sm">{{ $lab }}</dt>
                <dd class="text-3xl font-extrabold text-navy-900 tabular-nums">{{ $val }}</dd>
            </div>
        @endforeach
    </dl>
    @if ((float) $quiz->negative_mark > 0 && $attempt->wrong_count > 0)
        <p class="mt-2 text-xs text-slate-600">Negative marking of {{ $fmt($quiz->negative_mark) }} per wrong answer was applied.</p>
    @endif

    <div class="mt-6 grid gap-6 md:grid-cols-2">
        @if ($premium)
            <x-card title="Topic breakdown" class="!rounded-3xl md:col-span-2">
                <ul class="space-y-5" role="list">
                    @foreach ($topics as $t)
                        @php $good = $t['percent'] >= 70; $mid = $t['percent'] >= 40; @endphp
                        <li>
                            <div class="flex items-center justify-between gap-3 text-sm"><span class="font-semibold text-navy-900">{{ $t['topic'] }}</span><span class="shrink-0 text-slate-700">{{ $t['correct'] }}/{{ $t['total'] }} correct ({{ $t['percent'] }}%) <span class="ml-1 font-semibold {{ $good ? 'text-emerald-800' : ($mid ? 'text-amber-900' : 'text-red-800') }}">{{ $good ? 'Strong' : ($mid ? 'Improving' : 'Needs work') }}</span></span></div>
                            <div class="mt-1.5 h-3 overflow-hidden rounded-full bg-slate-100" role="img" aria-label="{{ $t['topic'] }}: {{ $t['percent'] }} percent correct"><div class="st-bar h-full w-full rounded-full {{ $good ? 'bg-emerald-600' : ($mid ? 'bg-amber-500' : 'bg-red-600') }}" style="--v: {{ max(0.02, $t['percent'] / 100) }}"></div></div>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-6 flex flex-wrap gap-2">
                    <x-button :href="route('attempts.review', $attempt)">Review all answers</x-button>
                    @if ($attempt->wrong_count > 0)<x-button :href="route('attempts.review', [$attempt, 'filter' => 'wrong'])" variant="outline">Only my wrong answers</x-button>@endif
                </div>
            </x-card>
        @else
            <div class="relative overflow-hidden rounded-3xl border border-amber-300 bg-gradient-to-br from-gold-50 to-white p-6 shadow-card sm:p-8 md:col-span-2">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex gap-4">
                        <x-icon-tile name="lock" tone="amber" size="lg" />
                        <div>
                            <h2 class="text-lg font-extrabold text-navy-900">Detailed review is premium</h2>
                            <p class="mt-1 text-sm text-slate-700">See which answers were right, the correct answers with explanations, and a topic-wise breakdown of your weak areas.</p>
                        </div>
                    </div>
                    @if ($quiz->course)<x-button :href="route('courses.show', $quiz->course)" variant="amber" size="lg" class="shrink-0">Unlock review</x-button>@endif
                </div>
            </div>
        @endif

        <x-card title="What next?" class="!rounded-3xl md:col-span-2">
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
                <p class="mt-4 rounded-2xl bg-brand-50 p-4 text-sm text-brand-900">Create a free account to save this result and track your progress. <a class="font-semibold underline" href="{{ route('register') }}">Sign up</a> or <a class="font-semibold underline" href="{{ route('login') }}">sign in</a>; your attempt will be attached automatically.</p>
            @endguest
        </x-card>
    </div>
</div>
@endsection
