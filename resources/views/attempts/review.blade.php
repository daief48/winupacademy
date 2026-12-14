@extends('layouts.app')
@section('title', 'Review: '.$quiz->title)

@section('content')
@php
    $filters = ['all' => 'All questions', 'wrong' => 'Wrong only', 'skipped' => 'Skipped only'];
    $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.') ?: '0';
@endphp
<div class="container-page max-w-3xl py-8 sm:py-12">
    <a href="{{ route('attempts.result', $attempt) }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-brand-700 hover:underline">&larr; Back to result</a>
    <x-page-header class="mt-2" title="Answer review" :subtitle="$quiz->title.' · '.$fmt($attempt->percentage).'%'" eyebrow="Premium review" />

    <nav aria-label="Filter review" class="mb-6 flex flex-wrap gap-2">
        @foreach ($filters as $key => $label)
            <a href="{{ route('attempts.review', $key === 'all' ? [$attempt] : [$attempt, 'filter' => $key]) }}" @if ($filter === $key) aria-current="page" @endif
                class="inline-flex min-h-11 items-center rounded-full px-5 text-sm font-semibold ring-1 ring-inset {{ $filter === $key ? 'bg-gradient-to-b from-brand-500 to-brand-700 text-white shadow-glow ring-white/20' : 'bg-white text-slate-700 ring-slate-300 hover:ring-brand-600' }}">{{ $label }} ({{ $counts[$key] }})</a>
        @endforeach
    </nav>

    @forelse ($items as $item)
        @php
            $q = $item['question'];
            $badge = ['correct' => ['success', 'Correct', 'check'], 'wrong' => ['danger', 'Wrong', 'x'], 'skipped' => ['neutral', 'Skipped', 'clock']][$item['status']];
            $edge = ['correct' => 'border-l-emerald-600', 'wrong' => 'border-l-red-600', 'skipped' => 'border-l-slate-400'][$item['status']];
        @endphp
        <article class="mb-6 rounded-3xl border border-line border-l-[6px] {{ $edge }} bg-white p-5 shadow-card sm:p-7" aria-labelledby="rq-{{ $item['number'] }}">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-bold text-slate-600">Question {{ $item['number'] }}@if ($q->topic) &middot; {{ $q->topic }}@endif</span>
                <span class="flex items-center gap-2"><x-badge :variant="$badge[0]"><x-icon :name="$badge[2]" class="size-3.5" />{{ $badge[1] }}</x-badge>
                    @if ($item['marks_awarded'] !== null)<span class="text-xs font-semibold text-slate-700">{{ $fmt($item['marks_awarded']) }} / {{ $fmt($item['max_marks']) }}</span>@endif</span>
            </div>
            <h2 id="rq-{{ $item['number'] }}" class="mt-3 text-lg font-extrabold whitespace-pre-line text-navy-900 sm:text-xl">{{ $q->text }}</h2>

            <ul class="mt-5 space-y-2.5" role="list">
                @foreach ($item['options'] as $o)
                    @php
                        $isCorrect = in_array($o->id, $item['correct'], true);
                        $picked = in_array($o->id, $item['selected'], true);
                        $cls = $isCorrect ? 'border-emerald-600 bg-emerald-50' : ($picked ? 'border-red-600 bg-red-50' : 'border-line bg-white');
                    @endphp
                    <li class="flex items-start gap-3 rounded-2xl border-2 p-3.5 text-base {{ $cls }}">
                        <span class="mt-0.5 shrink-0">@if ($isCorrect)<span class="grid size-6 place-items-center rounded-full bg-emerald-600 text-white"><x-icon name="check" class="size-4" /></span>@elseif ($picked)<span class="grid size-6 place-items-center rounded-full bg-red-600 text-white"><x-icon name="x" class="size-4" /></span>@else<span class="block size-6 rounded-full border-2 border-slate-300"></span>@endif</span>
                        <span class="min-w-0 flex-1 text-slate-900">{{ $o->text }}</span>
                        <span class="shrink-0 text-right text-xs font-bold {{ $isCorrect ? 'text-emerald-800' : 'text-red-800' }}">
                            @if ($picked && $isCorrect) Your answer, correct @elseif ($picked) Your answer @elseif ($isCorrect) Correct answer @endif
                        </span>
                    </li>
                @endforeach
            </ul>

            @if ($item['status'] === 'skipped')
                <p class="mt-3 text-sm font-medium text-slate-700">You skipped this question.</p>
            @endif

            @if ($q->explanation)
                <div class="mt-5 rounded-2xl border border-brand-100 bg-brand-50 p-4 text-slate-800"><p class="mb-1 flex items-center gap-2 font-extrabold text-brand-800"><x-icon name="info" class="size-5" /> Explanation</p><p class="whitespace-pre-line">{{ $q->explanation }}</p></div>
            @endif
        </article>
    @empty
        <x-empty-state title="Nothing to show" description="No questions match this filter." icon="check">
            <x-button :href="route('attempts.review', $attempt)" variant="secondary">Show all questions</x-button>
        </x-empty-state>
    @endforelse
</div>
@endsection
