@extends('layouts.app')
@section('title', 'Practice quizzes')
@section('meta_description', 'Free practice quizzes and premium mock tests for competency-based assessment preparation.')

@section('content')
@php
    $tabs = [
        ['All quizzes', null],
        ['Free', 'free'],
        ['Premium', 'premium'],
    ];
@endphp
<section class="bg-gradient-to-b from-navy-950 to-navy-900 text-white">
    <div class="container-page py-12 sm:py-16">
        <p class="text-sm font-semibold uppercase tracking-wide text-accent">Quiz centre</p>
        <h1 class="mt-2 max-w-2xl text-3xl font-extrabold text-white sm:text-4xl">Practice quizzes and mock tests</h1>
        <p class="mt-3 max-w-2xl text-navy-100">Try the free quizzes right now, no account needed. Premium mock tests unlock detailed answer review, explanations and topic analysis with your course.</p>
    </div>
</section>

<div class="container-page py-8 sm:py-10">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav aria-label="Filter quizzes" class="flex flex-wrap gap-2">
            @foreach ($tabs as [$label, $value])
                @php $active = ($access?->value) === $value; @endphp
                <a href="{{ route('quizzes.index', array_filter(['access' => $value, 'type' => $type?->value])) }}"
                    @if ($active) aria-current="page" @endif
                    class="rounded-full px-4 py-2 text-sm font-semibold ring-1 ring-inset transition {{ $active ? 'bg-brand-600 text-white ring-brand-600' : 'bg-white text-slate-700 ring-slate-300 hover:ring-brand-600' }}">{{ $label }}</a>
            @endforeach
        </nav>
        <nav aria-label="Filter by type" class="flex gap-2 text-sm">
            @foreach ([['Any type', null], ['Practice', 'practice'], ['Mock test', 'mock']] as [$label, $value])
                @php $active = ($type?->value) === $value; @endphp
                <a href="{{ route('quizzes.index', array_filter(['access' => $access?->value, 'type' => $value])) }}"
                    @if ($active) aria-current="page" @endif
                    class="rounded-lg px-3 py-1.5 font-medium {{ $active ? 'bg-navy-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $label }}</a>
            @endforeach
        </nav>
    </div>

    @if ($quizzes->isEmpty())
        <div class="mt-8"><x-empty-state title="No quizzes found" description="Try a different filter, or check back soon." icon="clipboard">
            <x-button :href="route('quizzes.index')" variant="secondary">Show all quizzes</x-button>
        </x-empty-state></div>
    @else
        <ul class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3" role="list">
            @foreach ($quizzes as $quiz)
                <li>
                    <x-quiz.card :quiz="$quiz" :locked="! $quiz->isFree() && ! in_array($quiz->course_id, $premiumCourses, true)" />
                </li>
            @endforeach
        </ul>

        @if ($quizzes->contains(fn ($q) => ! $q->isFree() && ! in_array($q->course_id, $premiumCourses, true)))
            <div class="mt-10 flex flex-col items-start justify-between gap-4 rounded-2xl bg-gradient-to-r from-brand-700 to-navy-900 p-6 text-white sm:flex-row sm:items-center sm:p-8">
                <div>
                    <h2 class="text-xl font-bold text-white">Unlock every mock test</h2>
                    <p class="mt-1 max-w-xl text-sm text-navy-100">Enrol in the course for premium quizzes, unlimited retakes, correct answers with explanations and topic-wise analysis.</p>
                </div>
                <x-button :href="route('courses.index')" variant="light" size="lg">See the course</x-button>
            </div>
        @endif
    @endif
</div>
@endsection
