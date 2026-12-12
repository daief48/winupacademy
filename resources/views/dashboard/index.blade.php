@extends('layouts.dashboard')
@section('title', 'Dashboard')
@section('heading', 'Overview')

@section('content')
@php
    $isPremium = $owned->isNotEmpty();
    $hour = (int) now()->format('G');
    $greet = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    $cp = $continue ? $progress[$continue->id] : null;
@endphp

<section aria-labelledby="welcome" class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <p class="text-sm font-semibold text-slate-600">{{ $greet }}</p>
        <h2 id="welcome" class="text-2xl font-extrabold text-navy-900 sm:text-3xl">Hello, {{ \Illuminate\Support\Str::before($user->name, ' ') }}</h2>
    </div>
    <p class="text-sm text-slate-600">Your account:
        <x-badge :type="$isPremium ? 'premium' : 'free'">{{ $isPremium ? 'Premium' : 'Free account' }}</x-badge>
    </p>
</section>

{{-- Hero: continue learning / start learning --}}
@if ($continue)
    <section aria-labelledby="continue-h" class="on-dark bg-aurora relative overflow-hidden rounded-[2rem] p-6 text-white shadow-lift sm:p-8">
        <x-aurora :grid="true" :blobs="false" :noise="true" />
        <div class="relative grid items-center gap-6 sm:grid-cols-[1fr_auto]">
            <div class="min-w-0">
                <p class="text-xs font-bold tracking-widest text-sky-glow uppercase">Continue learning</p>
                <h3 id="continue-h" class="mt-2 text-xl font-extrabold text-white sm:text-2xl">Next lesson: {{ $cp['next']->title }}</h3>
                <p class="mt-1 text-sm text-slate-300">{{ $continue->title }}</p>
                <x-student.progress-bar :percent="$cp['percent']" label="Course progress" tone="dark" class="mt-5 max-w-md" />
                <p class="mt-2 text-sm text-slate-300">{{ $cp['done'] }} of {{ $cp['total'] }} lessons completed ({{ $cp['percent'] }}%)</p>
                <div class="mt-5"><x-button :href="route('lessons.show', [$continue, $cp['next']])" variant="amber" size="lg">Continue <x-icon name="arrow-right" class="size-4" /></x-button></div>
            </div>
            <div class="hidden sm:block" aria-hidden="true">
                <div class="relative grid size-36 place-items-center">
                    <svg viewBox="0 0 36 36" class="st-ring size-full -rotate-90"><circle cx="18" cy="18" r="15.5" fill="none" stroke="rgba(255,255,255,.15)" stroke-width="3.2"/><circle cx="18" cy="18" r="15.5" fill="none" stroke="#5cb3ff" stroke-width="3.2" stroke-linecap="round" pathLength="100" stroke-dasharray="{{ $cp['percent'] }} 100"/></svg>
                    <span class="absolute text-2xl font-extrabold tabular-nums">{{ $cp['percent'] }}%</span>
                </div>
            </div>
        </div>
    </section>
@elseif ($upgrade)
    <section aria-labelledby="upgrade" class="on-dark bg-aurora relative overflow-hidden rounded-[2rem] p-6 text-white shadow-lift sm:p-8">
        <x-aurora :grid="true" :blobs="false" :noise="true" />
        <div class="relative flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
            <div class="max-w-xl">
                <x-badge variant="offer"><x-icon name="star" class="size-3.5" /> Premium</x-badge>
                <h2 id="upgrade" class="mt-3 text-2xl font-extrabold text-white sm:text-3xl">Unlock the full {{ $upgrade->title }} course</h2>
                <p class="mt-2 text-sm text-slate-300">Get every lesson, premium quizzes with explanations and review, progress tracking and performance analytics.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <x-button :href="route('checkout.show', $upgrade)" variant="amber" size="lg">Upgrade to Premium <x-icon name="arrow-right" class="size-5" /></x-button>
                <x-button :href="route('quizzes.index')" variant="glass" size="lg">Try free quizzes</x-button>
            </div>
        </div>
    </section>
@endif

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <x-stat-card label="Quizzes taken" :value="$summary['attempts']" icon="clipboard" :href="route('dashboard.history')" />
    <x-stat-card label="Average score" :value="$summary['average'] !== null ? $summary['average'].'%' : 'None yet'" icon="chart" :href="route('dashboard.analytics')" />
    <x-stat-card label="Best score" :value="$summary['best'] !== null ? $summary['best'].'%' : 'None yet'" icon="star" />
    <x-stat-card label="Quizzes passed" :value="$summary['passed']" icon="check" />
</div>

@if ($owned->isNotEmpty())
    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($owned as $course)
            @php $p = $progress[$course->id]; @endphp
            <x-card :title="$course->title" class="h-full">
                <x-slot:header><x-badge type="premium" /></x-slot:header>
                <x-student.progress-bar :percent="$p['percent']" :label="'Progress in '.$course->title" />
                <p class="mt-2 text-sm text-slate-600">{{ $p['done'] }} of {{ $p['total'] }} lessons completed ({{ $p['percent'] }}%)</p>
                <div class="mt-4"><x-button :href="route('dashboard.course', $course)" variant="secondary" size="sm">Open course</x-button></div>
            </x-card>
        @endforeach
    </div>
@endif

<x-card title="Recent quiz attempts">
    <x-slot:header><a href="{{ route('dashboard.history') }}" class="text-sm font-semibold text-brand-700 hover:underline">View all</a></x-slot:header>
    @if ($recentAttempts->isEmpty())
        <x-empty-state title="No quiz attempts yet" description="Take a free practice quiz to see your results here.">
            <x-button :href="route('quizzes.index')">Browse quizzes</x-button>
        </x-empty-state>
    @else
        @include('dashboard.partials.attempts', ['attempts' => $recentAttempts])
    @endif
</x-card>
@endsection
