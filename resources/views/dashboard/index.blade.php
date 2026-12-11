@extends('layouts.dashboard')
@section('title', 'Dashboard')
@section('heading', 'Overview')

@section('content')
@php $isPremium = $owned->isNotEmpty(); @endphp

<section aria-labelledby="welcome" class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h2 id="welcome" class="text-xl font-bold text-navy-900">Hello, {{ \Illuminate\Support\Str::before($user->name, ' ') }}</h2>
        <p class="text-sm text-slate-600">Your account:
            <x-badge :type="$isPremium ? 'premium' : 'free'">{{ $isPremium ? 'Premium' : 'Free account' }}</x-badge>
        </p>
    </div>
</section>

@if ($upgrade)
    <section aria-labelledby="upgrade" class="rounded-2xl bg-navy-900 p-6 text-white shadow-card sm:p-8">
        <h2 id="upgrade" class="text-xl font-bold text-white">Unlock the full {{ $upgrade->title }} course</h2>
        <p class="mt-1 max-w-2xl text-sm text-navy-100">Get every lesson, premium quizzes with explanations and review, progress tracking and performance analytics.</p>
        <div class="mt-4 flex flex-wrap gap-3">
            <x-button :href="route('checkout.show', $upgrade)" variant="light" size="lg">Upgrade to Premium <x-icon name="arrow-right" class="size-5" /></x-button>
            <x-button :href="route('quizzes.index')" variant="outline" size="lg" class="!bg-transparent !text-white !border-white/40">Try free quizzes</x-button>
        </div>
    </section>
@endif

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <x-stat-card label="Quizzes taken" :value="$summary['attempts']" icon="clipboard" :href="route('dashboard.history')" />
    <x-stat-card label="Average score" :value="$summary['average'] !== null ? $summary['average'].'%' : 'None yet'" icon="chart" :href="route('dashboard.analytics')" />
    <x-stat-card label="Best score" :value="$summary['best'] !== null ? $summary['best'].'%' : 'None yet'" icon="star" />
    <x-stat-card label="Quizzes passed" :value="$summary['passed']" icon="check" />
</div>

@if ($continue)
    @php $p = $progress[$continue->id]; @endphp
    <x-card title="Continue learning">
        <p class="text-sm text-slate-500">{{ $continue->title }}</p>
        <p class="mt-1 text-lg font-semibold text-navy-900">Next lesson: {{ $p['next']->title }}</p>
        <x-student.progress-bar :percent="$p['percent']" label="Course progress" class="mt-3" />
        <p class="mt-1 text-xs text-slate-500">{{ $p['done'] }} of {{ $p['total'] }} lessons completed ({{ $p['percent'] }}%)</p>
        <div class="mt-4"><x-button :href="route('lessons.show', [$continue, $p['next']])">Continue <x-icon name="arrow-right" class="size-4" /></x-button></div>
    </x-card>
@endif

@foreach ($owned as $course)
    @php $p = $progress[$course->id]; @endphp
    <x-card :title="$course->title">
        <x-slot:header><x-badge type="premium" /></x-slot:header>
        <x-student.progress-bar :percent="$p['percent']" :label="'Progress in '.$course->title" />
        <p class="mt-1 text-sm text-slate-600">{{ $p['done'] }} of {{ $p['total'] }} lessons completed ({{ $p['percent'] }}%)</p>
        <div class="mt-3"><x-button :href="route('dashboard.course', $course)" variant="secondary" size="sm">Open course</x-button></div>
    </x-card>
@endforeach

<x-card title="Recent quiz attempts">
    <x-slot:header><a href="{{ route('dashboard.history') }}" class="text-sm font-medium text-brand-700 hover:underline">View all</a></x-slot:header>
    @if ($recentAttempts->isEmpty())
        <x-empty-state title="No quiz attempts yet" description="Take a free practice quiz to see your results here.">
            <x-button :href="route('quizzes.index')">Browse quizzes</x-button>
        </x-empty-state>
    @else
        @include('dashboard.partials.attempts', ['attempts' => $recentAttempts])
    @endif
</x-card>
@endsection
