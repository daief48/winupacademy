@extends('layouts.app')
@section('title', $quiz->title)
@section('meta_description', \Illuminate\Support\Str::limit($quiz->description ?? 'Practice quiz', 150))

@section('content')
@php
    $pass = rtrim(rtrim((string) $quiz->pass_mark, '0'), '.');
    $neg = (float) $quiz->negative_mark;
    $left = $limit === null ? null : max(0, $limit - $used);
    $resumable = $decision?->resumable;
@endphp
<div class="container-page py-8 sm:py-12">
    <nav aria-label="Breadcrumb" class="mb-4 text-sm text-slate-600">
        <a href="{{ route('quizzes.index') }}" class="font-medium text-brand-700 hover:underline">Quizzes</a> <span aria-hidden="true">/</span> <span class="text-slate-700">{{ $quiz->title }}</span>
    </nav>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="rounded-3xl border border-line bg-white p-6 shadow-card sm:p-8">
                <div class="flex flex-wrap items-center gap-2">
                    @if ($quiz->isFree())
                        <x-badge type="free" />
                    @elseif (! $canView)
                        <x-badge type="locked">Premium &middot; Locked</x-badge>
                    @else
                        <x-badge type="premium" />
                    @endif
                    <x-badge variant="neutral">{{ $quiz->type->label() }}</x-badge>
                </div>
                <h1 class="mt-4 text-3xl font-extrabold sm:text-4xl">{{ $quiz->title }}</h1>
                <p class="mt-1 text-sm font-medium text-slate-500">{{ $quiz->course?->title }}</p>
                @if ($quiz->description)<p class="mt-4 text-slate-700">{{ $quiz->description }}</p>@endif

                <h2 class="mt-8 text-lg font-extrabold">Before you begin</h2>
                <ul class="mt-3 grid gap-3 text-sm sm:grid-cols-2" role="list">
                    <li class="flex gap-3 rounded-2xl border border-line bg-canvas p-4"><x-icon name="question" class="mt-0.5 size-5 shrink-0 text-brand-700" /><span><strong class="block text-navy-900">{{ $questionCount }} questions</strong>Single choice, multiple choice and true/false.</span></li>
                    <li class="flex gap-3 rounded-2xl border border-line bg-canvas p-4"><x-icon name="clock" class="mt-0.5 size-5 shrink-0 text-brand-700" /><span><strong class="block text-navy-900">{{ $quiz->duration_minutes ? $quiz->duration_minutes.' minutes' : 'No time limit' }}</strong>{{ $quiz->duration_minutes ? 'The timer runs on our server and keeps counting if you close the page.' : 'Take your time; you can leave and resume.' }}</span></li>
                    <li class="flex gap-3 rounded-2xl border border-line bg-canvas p-4"><x-icon name="check" class="mt-0.5 size-5 shrink-0 text-brand-700" /><span><strong class="block text-navy-900">Pass mark {{ $pass }}%</strong>Your percentage is shown as soon as you submit.</span></li>
                    <li class="flex gap-3 rounded-2xl border border-line bg-canvas p-4"><x-icon name="info" class="mt-0.5 size-5 shrink-0 text-brand-700" /><span><strong class="block text-navy-900">{{ $neg > 0 ? 'Negative marking: -'.rtrim(rtrim(number_format($neg, 2), '0'), '.').' per wrong answer' : 'No negative marking' }}</strong>{{ $neg > 0 ? 'Unanswered questions score 0. Multiple-choice needs every correct option and no wrong one.' : 'Multiple-choice needs every correct option and no wrong one.' }}</span></li>
                </ul>
                @if ($quiz->randomize_questions || $quiz->randomize_options)
                    <p class="mt-4 text-xs text-slate-600">Questions{{ $quiz->randomize_options ? ' and options' : '' }} appear in a different order on each attempt.</p>
                @endif
            </section>

            @if ($past->isNotEmpty())
                <x-card title="Your previous attempts" :padding="false">
                    <ul class="divide-y divide-slate-100" role="list">
                        @foreach ($past as $a)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 sm:px-6">
                                <div>
                                    <p class="text-sm font-semibold text-navy-900">{{ number_format((float) $a->percentage, 0) }}% <span class="font-normal text-slate-500">({{ rtrim(rtrim((string) $a->score, '0'), '.') ?: '0' }}/{{ rtrim(rtrim((string) $a->max_score, '0'), '.') ?: '0' }})</span></p>
                                    <p class="text-xs text-slate-500">{{ ($a->submitted_at ?? $a->started_at)->diffForHumans() }}</p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <x-badge :variant="$a->passed ? 'success' : 'danger'">{{ $a->passed ? 'Passed' : 'Not passed' }}</x-badge>
                                    <a class="text-sm font-semibold text-brand-700 hover:underline" href="{{ route('attempts.result', $a) }}">View result</a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </x-card>
            @endif
        </div>

        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
            @if (! $canView)
                <x-card class="!rounded-3xl border-amber-300 bg-gradient-to-b from-gold-50 to-white">
                    <x-icon-tile name="lock" tone="amber" size="lg" />
                    <h2 class="mt-4 text-lg font-bold">Premium quiz</h2>
                    <p class="mt-1 text-sm text-slate-600">This mock test is included with <strong>{{ $quiz->course?->title }}</strong>. Enrol to unlock it with unlimited retakes, answer review and explanations.</p>
                    @if ($quiz->course)
                        <x-button :href="route('courses.show', $quiz->course)" variant="amber" size="lg" block class="mt-5">Unlock with the course</x-button>
                    @endif
                    @guest
                        <p class="mt-3 text-center text-sm text-slate-600">Already enrolled? <a class="font-semibold text-brand-700 hover:underline" href="{{ route('login') }}">Sign in</a></p>
                    @endguest
                </x-card>
            @else
                <x-card class="!rounded-3xl shadow-lift">
                    @if ($resumable)
                        <h2 class="text-lg font-bold">Attempt in progress</h2>
                        <p class="mt-1 text-sm text-slate-600">You have an unfinished attempt. Pick up where you left off.</p>
                        <x-button :href="route('attempts.show', $resumable)" size="lg" block class="mt-4">Resume attempt</x-button>
                    @elseif ($decision->allowed)
                        <h2 class="text-lg font-bold">Ready when you are</h2>
                        @auth
                            <p class="mt-1 text-sm text-slate-600">
                                @if ($left === null) Unlimited attempts. @else {{ $left }} of {{ $limit }} {{ \Illuminate\Support\Str::plural('attempt', $limit) }} left. @endif
                            </p>
                            <form method="POST" action="{{ route('quizzes.start', $quiz) }}" class="mt-4" x-data="{ busy: false }" x-on:submit="busy = true">
                                @csrf
                                <x-button type="submit" size="lg" block x-bind:disabled="busy">{{ $past->isEmpty() ? 'Start quiz' : 'Retake quiz' }} <x-icon name="arrow-right" class="size-4" /></x-button>
                            </form>
                        @else
                            <p class="mt-1 text-sm text-slate-600">Sign in or create a free account to take this quiz and keep your results.</p>
                            <div class="mt-4 grid gap-2">
                                <x-button :href="route('login')" size="lg" block>Log in to start</x-button>
                                <x-button :href="route('register')" variant="outline" block>Create free account</x-button>
                            </div>
                        @endauth
                    @else
                        <h2 class="text-lg font-bold">Not available right now</h2>
                        <x-alert type="warning" class="mt-3">{{ $decision->message }}</x-alert>
                        @guest
                            <div class="mt-4 grid gap-2">
                                <x-button :href="route('register')" block>Create free account</x-button>
                                <x-button :href="route('login')" variant="outline" block>Sign in</x-button>
                            </div>
                        @endguest
                        @if ($past->isNotEmpty())
                            <x-button :href="route('attempts.result', $past->first())" variant="outline" block class="mt-3">View your last result</x-button>
                        @endif
                    @endif
                    @if (! $premium && $quiz->isFree())
                        <p class="mt-4 rounded-xl bg-gold-50 p-3 text-xs text-gold-700 ring-1 ring-amber-200"><x-icon name="star" class="mr-1 inline size-4" /> Premium students also get correct answers, explanations and topic analysis after every attempt.</p>
                    @endif
                </x-card>
            @endif

            @if ($quiz->leaderboard_enabled && $canView)
                <x-button :href="route('quizzes.leaderboard', $quiz)" variant="outline" block><x-icon name="star" class="size-4" /> View leaderboard</x-button>
            @endif
        </aside>
    </div>
</div>
@endsection
