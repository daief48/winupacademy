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
    <x-card>
        <div class="flex flex-wrap items-center gap-4">
            <x-badge type="locked" />
            <div class="min-w-0 flex-1">
                <h2 class="text-lg font-semibold text-navy-900">Topic and module breakdown is a Premium feature</h2>
                <p class="text-sm text-slate-600">See which topics and modules need more practice, based on every quiz you submit.</p>
            </div>
            @if ($upgrade)<x-button :href="route('checkout.show', $upgrade)">Upgrade to Premium</x-button>@endif
        </div>
    </x-card>
@elseif ($topics->isEmpty())
    <x-empty-state title="Nothing to analyse yet" description="Submit a few quizzes and your strengths and weak spots will show up here.">
        <x-button :href="route('quizzes.index')">Take a quiz</x-button>
    </x-empty-state>
@else
    <div class="grid gap-6 lg:grid-cols-2">
        <x-card title="By topic (weakest first)"><x-student.bar-list :rows="$topics" caption="Accuracy by topic" /></x-card>
        <x-card title="By module (weakest first)"><x-student.bar-list :rows="$modules" caption="Accuracy by module" /></x-card>
    </div>
    <p class="text-xs text-slate-500">Accuracy counts answered questions in submitted attempts. Green is 70% or more, amber 50 to 69%, red below 50%.</p>
@endif
@endsection
