@extends('layouts.dashboard')
@section('title', 'Analytics')
@section('heading', 'Performance analytics')

@section('content')
<div class="grid gap-4 sm:grid-cols-3">
    <x-stat-card label="Quizzes taken" :value="$summary['attempts']" icon="clipboard" />
    <x-stat-card label="Average score" :value="$summary['average'] !== null ? $summary['average'].'%' : 'None yet'" icon="chart" />
    <x-stat-card label="Best score" :value="$summary['best'] !== null ? $summary['best'].'%' : 'None yet'" icon="star" />
</div>

@if (! $unlocked)
    <section class="relative overflow-hidden rounded-3xl border border-amber-300 bg-gradient-to-br from-gold-50 to-white p-6 shadow-card sm:p-8">
        <div class="flex flex-wrap items-center gap-5">
            <x-icon-tile name="lock" tone="amber" size="lg" />
            <div class="min-w-0 flex-1">
                <x-badge type="locked" />
                <h2 class="mt-2 text-lg font-extrabold text-navy-900">Topic and module breakdown is a Premium feature</h2>
                <p class="mt-1 text-sm text-slate-700">See which topics and modules need more practice, based on every quiz you submit.</p>
            </div>
            @if ($upgrade)<x-button :href="route('checkout.show', $upgrade)" variant="amber" size="lg">Upgrade to Premium</x-button>@endif
        </div>
    </section>
@elseif ($topics->isEmpty())
    <x-empty-state title="Nothing to analyse yet" description="Submit a few quizzes and your strengths and weak spots will show up here.">
        <x-button :href="route('quizzes.index')">Take a quiz</x-button>
    </x-empty-state>
@else
    <div class="grid gap-6 lg:grid-cols-2">
        <x-card title="By topic (weakest first)"><x-student.bar-list :rows="$topics" caption="Accuracy by topic" /></x-card>
        <x-card title="By module (weakest first)"><x-student.bar-list :rows="$modules" caption="Accuracy by module" /></x-card>
    </div>
    <p class="text-xs text-slate-600">Accuracy counts answered questions in submitted attempts. Strong is 70% or more, Improving 50 to 69%, Needs work below 50%.</p>
@endif
@endsection
