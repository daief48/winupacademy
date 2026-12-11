@extends('layouts.app')
@section('title', 'Review: '.$quiz->title)

@section('content')
@php
    $filters = ['all' => 'All questions', 'wrong' => 'Wrong only', 'skipped' => 'Skipped only'];
    $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.') ?: '0';
@endphp
<div class="container-page max-w-3xl py-8 sm:py-12">
    <a href="{{ route('attempts.result', $attempt) }}" class="text-sm font-semibold text-brand-700 hover:underline">&larr; Back to result</a>
    <x-page-header class="mt-4" title="Answer review" :subtitle="$quiz->title.' · '.$fmt($attempt->percentage).'%'" />

    <nav aria-label="Filter review" class="mb-6 flex flex-wrap gap-2">
        @foreach ($filters as $key => $label)
            <a href="{{ route('attempts.review', $key === 'all' ? [$attempt] : [$attempt, 'filter' => $key]) }}" @if ($filter === $key) aria-current="page" @endif
                class="rounded-full px-4 py-2 text-sm font-semibold ring-1 ring-inset {{ $filter === $key ? 'bg-brand-600 text-white ring-brand-600' : 'bg-white text-slate-700 ring-slate-300 hover:ring-brand-600' }}">{{ $label }} ({{ $counts[$key] }})</a>
        @endforeach
    </nav>

    @forelse ($items as $item)
        @php
            $q = $item['question'];
            $badge = ['correct' => ['success', 'Correct'], 'wrong' => ['danger', 'Wrong'], 'skipped' => ['neutral', 'Skipped']][$item['status']];
        @endphp
        <article class="mb-5 rounded-2xl border border-slate-200/70 bg-white p-5 shadow-card sm:p-6" aria-labelledby="rq-{{ $item['number'] }}">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-semibold text-slate-500">Question {{ $item['number'] }}@if ($q->topic) &middot; {{ $q->topic }}@endif</span>
                <span class="flex items-center gap-2"><x-badge :variant="$badge[0]">{{ $badge[1] }}</x-badge>
                    @if ($item['marks_awarded'] !== null)<span class="text-xs font-semibold text-slate-600">{{ $fmt($item['marks_awarded']) }} / {{ $fmt($item['max_marks']) }}</span>@endif</span>
            </div>
            <h2 id="rq-{{ $item['number'] }}" class="mt-2 text-base font-bold whitespace-pre-line text-navy-900 sm:text-lg">{{ $q->text }}</h2>

            <ul class="mt-4 space-y-2" role="list">
                @foreach ($item['options'] as $o)
                    @php
                        $isCorrect = in_array($o->id, $item['correct'], true);
                        $picked = in_array($o->id, $item['selected'], true);
                        $cls = $isCorrect ? 'border-emerald-500 bg-emerald-50' : ($picked ? 'border-red-400 bg-red-50' : 'border-slate-200');
                    @endphp
                    <li class="flex items-start gap-3 rounded-xl border p-3 text-sm {{ $cls }}">
                        <span class="mt-0.5 shrink-0">@if ($isCorrect)<x-icon name="check" class="size-5 text-emerald-600" />@elseif ($picked)<x-icon name="x" class="size-5 text-red-600" />@else<span class="block size-5"></span>@endif</span>
                        <span class="flex-1 text-slate-800">{{ $o->text }}</span>
                        <span class="shrink-0 text-xs font-semibold {{ $isCorrect ? 'text-emerald-700' : 'text-red-700' }}">
                            @if ($picked && $isCorrect) Your answer, correct @elseif ($picked) Your answer @elseif ($isCorrect) Correct answer @endif
                        </span>
                    </li>
                @endforeach
            </ul>

            @if ($q->explanation)
                <div class="mt-4 rounded-xl bg-brand-50 p-4 text-sm text-slate-800"><p class="mb-1 font-bold text-brand-800">Explanation</p><p class="whitespace-pre-line">{{ $q->explanation }}</p></div>
            @endif
        </article>
    @empty
        <x-empty-state title="Nothing to show" description="No questions match this filter." icon="check">
            <x-button :href="route('attempts.review', $attempt)" variant="secondary">Show all questions</x-button>
        </x-empty-state>
    @endforelse
</div>
@endsection
