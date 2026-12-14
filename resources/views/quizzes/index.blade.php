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
<x-public.page-hero eyebrow="Quiz centre" title="Practice quizzes and mock tests" highlight="mock tests" subtitle="Try the free quizzes right now, no account needed. Premium mock tests unlock detailed answer review, explanations and topic analysis with your course." />

<div class="container-page py-8 sm:py-10">
    <div class="flex flex-col gap-4 rounded-3xl border border-line bg-white p-4 shadow-card md:flex-row md:items-center md:justify-between">
        <nav aria-label="Filter quizzes" class="flex flex-wrap gap-2">
            @foreach ($tabs as [$label, $value])
                @php $active = ($access?->value) === $value; @endphp
                <a href="{{ route('quizzes.index', array_filter(['access' => $value, 'type' => $type?->value])) }}"
                    @if ($active) aria-current="page" @endif
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-full px-5 text-sm font-semibold ring-1 ring-inset transition {{ $active ? 'bg-gradient-to-b from-brand-500 to-brand-700 text-white shadow-glow ring-white/20' : 'bg-white text-slate-700 ring-slate-300 hover:ring-brand-600 hover:text-brand-700' }}">@if ($active)<x-icon name="check" class="size-4" />@endif{{ $label }}</a>
            @endforeach
        </nav>
        <nav aria-label="Filter by type" class="flex flex-wrap items-center gap-1 rounded-full bg-slate-100 p-1 text-sm">
            @foreach ([['Any type', null], ['Practice', 'practice'], ['Mock test', 'mock']] as [$label, $value])
                @php $active = ($type?->value) === $value; @endphp
                <a href="{{ route('quizzes.index', array_filter(['access' => $access?->value, 'type' => $value])) }}"
                    @if ($active) aria-current="page" @endif
                    class="inline-flex min-h-10 items-center rounded-full px-4 font-semibold {{ $active ? 'bg-navy-900 text-white shadow-sm' : 'text-slate-700 hover:bg-white' }}">{{ $label }}</a>
            @endforeach
        </nav>
    </div>

    @if ($bundles->isNotEmpty())
        <section class="mt-8">
            <h2 class="text-lg font-extrabold text-navy-900">Packages <span class="text-sm font-medium text-slate-500">— several quizzes, one price</span></h2>
            <ul class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" role="list">
                @foreach ($bundles as $bundle)
                    <li class="flex h-full flex-col rounded-3xl border border-gold-300 bg-gradient-to-b from-gold-50/70 to-white p-5 shadow-card">
                        <div class="flex items-center gap-2"><x-badge type="premium">Package</x-badge><span class="text-xs font-semibold text-slate-600">{{ $bundle->quizzes->count() }} quizzes</span></div>
                        <h3 class="mt-3 text-lg font-extrabold text-navy-900">{{ $bundle->title }}</h3>
                        @if ($bundle->description)<p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $bundle->description }}</p>@endif
                        <ul class="mt-3 space-y-1 text-sm text-slate-700">
                            @foreach ($bundle->quizzes->take(4) as $q)
                                <li class="flex items-start gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-emerald-600" /> {{ $q->title }}</li>
                            @endforeach
                            @if ($bundle->quizzes->count() > 4)<li class="text-xs text-slate-500">+ {{ $bundle->quizzes->count() - 4 }} more</li>@endif
                        </ul>
                        <div class="mt-5 flex-1"></div>
                        <div class="flex items-center justify-between gap-3 border-t border-gold-200 pt-4">
                            <span class="text-xl font-extrabold text-navy-900">{{ \App\Support\Money::format($bundle->price) }}</span>
                            <x-button :href="route('bundles.buy', $bundle)" variant="amber" size="sm">Buy package <x-icon name="arrow-right" class="size-4" /></x-button>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($quizzes->isEmpty())
        <div class="mt-8"><x-empty-state title="No quizzes found" description="Try a different filter, or check back soon." icon="clipboard">
            <x-button :href="route('quizzes.index')" variant="secondary">Show all quizzes</x-button>
        </x-empty-state></div>
    @else
        <ul class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" role="list">
            @foreach ($quizzes as $quiz)
                <li>
                    <x-quiz.card :quiz="$quiz" :locked="! $quiz->isFree() && ! in_array($quiz->id, $ownedQuizzes, true)" />
                </li>
            @endforeach
        </ul>

        @if ($quizzes->contains(fn ($q) => ! $q->isFree() && ! in_array($q->id, $ownedQuizzes, true)))
            <section class="on-dark bg-aurora relative mt-10 overflow-hidden rounded-[2rem] p-6 text-white shadow-lift sm:p-8">
                <x-aurora :grid="true" :blobs="false" :noise="true" />
                <div class="relative flex flex-col items-start justify-between gap-5 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-xl font-extrabold text-white sm:text-2xl">Unlock every mock test</h2>
                        <p class="mt-1 max-w-xl text-sm text-slate-300">Buy a premium quiz to unlock it — unlimited retakes, correct answers with explanations and topic-wise analysis.</p>
                    </div>
                </div>
            </section>
        @endif
    @endif
</div>
@endsection
