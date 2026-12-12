@extends('layouts.app')
@section('title', $quiz->title.' (in progress)')
@section('main_class', 'flex-1 bg-canvas')

@section('content')
@php
    $config = [
        'uuid' => $attempt->uuid,
        'ids' => collect($items)->pluck('id')->all(),
        'answers' => $answers,
        'remaining' => $remaining,
        'answerUrl' => route('attempts.answer', $attempt),
    ];
    $letters = range('A', 'Z');
@endphp
<div x-data="quizRunner(@js($config))" x-on:keydown.alt.right.window.prevent="next()" x-on:keydown.alt.left.window.prevent="prev()" class="pb-28 lg:pb-10">
    {{-- Sticky focus bar: title, question X of N, determinate bar, timer (timed quizzes only), submit --}}
    <div class="sticky top-[4.5rem] z-30 border-b border-line bg-white/95 shadow-card">
        <div class="container-page flex items-center gap-3 py-3 sm:gap-5">
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-extrabold text-navy-900">{{ $quiz->title }}</p>
                <div class="mt-1.5 flex items-center gap-3">
                    <p class="shrink-0 text-xs font-bold text-brand-700 sm:text-sm">Question <span x-text="index + 1"></span> of <span x-text="total"></span></p>
                    <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-brand-50 ring-1 ring-inset ring-brand-100" role="progressbar" aria-label="Questions answered" aria-valuemin="0" :aria-valuemax="total" :aria-valuenow="answeredCount">
                        <div class="st-bar h-full w-full rounded-full bg-gradient-to-r from-brand-600 to-accent" :style="`--v:${progress / 100}`"></div>
                    </div>
                    <span class="hidden shrink-0 text-xs font-medium text-slate-600 sm:inline"><span x-text="answeredCount"></span>/<span x-text="total"></span> answered</span>
                </div>
            </div>
            <template x-if="remaining !== null">
                <div role="timer" aria-live="off" aria-label="Time remaining"
                    class="flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-bold tabular-nums ring-1 ring-inset"
                    :class="urgent ? 'bg-red-50 text-red-800 ring-red-300' : (warning ? 'bg-amber-50 text-amber-900 ring-amber-300' : 'bg-slate-100 text-navy-900 ring-slate-200')">
                    <x-icon name="clock" class="size-4" /> <span x-text="clock"></span>
                    <span x-show="urgent" x-cloak class="hidden text-xs sm:inline">Last minute</span>
                </div>
            </template>
            <x-button class="shrink-0" size="sm" variant="navy" x-on:click="$dispatch('open-modal', 'confirm-submit')" x-bind:disabled="submitting">Submit</x-button>
        </div>
    </div>

    <div class="sr-only" role="status" aria-live="polite" x-text="announce"></div>

    <div class="container-page mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_17rem]">
        <section aria-label="Question" class="min-w-0">
            @foreach ($items as $i => $item)
                @php $multi = $item['type'] === 'multiple'; @endphp
                <div x-show="index === {{ $i }}" @if ($i > 0) x-cloak @endif class="rounded-3xl border border-line bg-white p-5 shadow-card sm:p-8">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-bold text-slate-600">
                        <span class="rounded-full bg-brand-50 px-3 py-1 text-brand-800">Question {{ $i + 1 }} of {{ count($items) }}</span>
                        <span>{{ $item['marks'] }} {{ $item['marks'] === '1' ? 'mark' : 'marks' }}</span>
                    </div>
                    <h2 id="qh-{{ $i }}" tabindex="-1" class="mt-4 text-xl leading-snug font-extrabold whitespace-pre-line text-navy-900 outline-none sm:text-2xl">{{ $item['text'] }}</h2>
                    <p class="mt-2 flex items-center gap-2 text-sm text-slate-600">
                        @if ($multi)<x-badge variant="info"><x-icon name="check" class="size-3.5" /> Multiple choice</x-badge>@endif
                        {{ ['single' => 'Choose one answer.', 'multiple' => 'Select all that apply. You need every correct option and no wrong one.', 'true_false' => 'Choose true or false.'][$item['type']] ?? '' }}
                    </p>

                    <fieldset class="mt-6">
                        <legend class="sr-only">Answer options for question {{ $i + 1 }}</legend>
                        <div class="grid gap-3">
                            @foreach ($item['options'] as $oi => $option)
                                <label class="q-opt">
                                    <input type="{{ $multi ? 'checkbox' : 'radio' }}" name="q{{ $item['id'] }}" value="{{ $option['id'] }}"
                                        :checked="isSelected({{ $item['id'] }}, {{ $option['id'] }})"
                                        x-on:change="choose({{ $item['id'] }}, {{ $option['id'] }}, '{{ $multi ? 'multiple' : 'single' }}', $event.target.checked)">
                                    <span class="q-mark {{ $multi ? 'is-check' : 'is-radio' }}" aria-hidden="true"><x-icon name="check" /></span>
                                    <span class="q-key" aria-hidden="true">{{ $letters[$oi] ?? '' }}</span>
                                    <span class="min-w-0 flex-1 text-base leading-snug text-slate-900">{{ $option['text'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4 text-sm">
                        <div class="flex items-center gap-2">
                            <button type="button" class="inline-flex min-h-11 items-center rounded-full px-4 font-semibold text-slate-700 hover:bg-slate-100 hover:text-brand-700 disabled:opacity-40" x-on:click="clear({{ $item['id'] }})" :disabled="!(answers[{{ $item['id'] }}] || []).length">Clear answer</button>
                            <button type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-full px-4 font-semibold hover:bg-amber-50" :class="flags[{{ $item['id'] }}] ? 'bg-amber-50 text-amber-900 ring-1 ring-amber-300' : 'text-slate-700'" :aria-pressed="!!flags[{{ $item['id'] }}]" x-on:click="toggleFlag({{ $item['id'] }})">
                                <x-icon name="tag" class="size-4" /><span x-text="flags[{{ $item['id'] }}] ? 'Flagged for review' : 'Flag for review'"></span>
                            </button>
                        </div>
                        <p class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600" aria-live="off">
                            <span x-show="saveState === 'saving'" class="inline-flex items-center gap-1.5"><span class="size-2 animate-pulse rounded-full bg-brand-500"></span>Saving…</span>
                            <span x-show="saveState === 'saved'" x-cloak class="inline-flex items-center gap-1.5 text-emerald-800"><x-icon name="check" class="size-4" />All changes saved</span>
                            <span x-show="saveState === 'error'" x-cloak class="font-semibold text-red-700" x-text="saveMessage"></span>
                        </p>
                    </div>
                </div>
            @endforeach

            {{-- Action bar: fixed to the bottom on mobile, inline on desktop --}}
            <div class="fixed inset-x-0 bottom-0 z-30 flex items-center justify-between gap-3 border-t border-line bg-white/95 px-4 py-3 shadow-pop lg:static lg:z-auto lg:mt-5 lg:border-0 lg:bg-transparent lg:p-0 lg:shadow-none">
                <x-button variant="outline" size="lg" class="min-h-12 flex-1 lg:flex-none" x-on:click="prev()" x-bind:disabled="index === 0">&larr; Previous</x-button>
                <template x-if="index < total - 1"><x-button size="lg" class="min-h-12 flex-1 lg:flex-none" x-on:click="next()">Next &rarr;</x-button></template>
                <template x-if="index === total - 1"><x-button variant="amber" size="lg" class="min-h-12 flex-1 lg:flex-none" x-on:click="$dispatch('open-modal', 'confirm-submit')">Review &amp; submit</x-button></template>
            </div>
        </section>

        <aside aria-label="Question palette" class="lg:sticky lg:top-44 lg:self-start">
            <div class="rounded-3xl border border-line bg-white p-5 shadow-card">
                <h2 class="text-sm font-extrabold text-navy-900">Questions</h2>
                <div class="mt-3 grid grid-cols-6 gap-2 sm:grid-cols-10 lg:grid-cols-5">
                    <template x-for="(id, i) in ids" :key="id">
                        <button type="button" x-on:click="go(i)" :aria-label="paletteLabel(i)" :aria-current="index === i ? 'true' : null"
                            class="relative grid aspect-square min-h-11 place-items-center rounded-xl text-sm font-bold ring-1 ring-inset transition"
                            :class="[index === i ? 'outline-2 outline-offset-2 outline-navy-900 outline' : '', (answers[id] || []).length ? 'bg-brand-600 text-white ring-brand-600' : 'bg-white text-slate-700 ring-slate-300 hover:ring-brand-600']">
                            <span x-text="i + 1"></span>
                            <span x-show="flags[id]" x-cloak class="absolute -top-1 -right-1 size-3.5 rounded-full bg-amber-400 ring-2 ring-white"></span>
                        </button>
                    </template>
                </div>
                <dl class="mt-4 space-y-1.5 text-xs text-slate-700">
                    <div class="flex items-center gap-2"><span class="size-3.5 rounded bg-brand-600"></span> Answered</div>
                    <div class="flex items-center gap-2"><span class="size-3.5 rounded bg-white ring-1 ring-slate-400"></span> Not answered</div>
                    <div class="flex items-center gap-2"><span class="size-3.5 rounded-full bg-amber-400"></span> Flagged for review</div>
                </dl>
                <p class="mt-3 hidden text-xs text-slate-600 lg:block">Tip: Alt + arrow keys move between questions.</p>
            </div>
        </aside>
    </div>

    <form method="POST" action="{{ route('attempts.submit', $attempt) }}" x-ref="submitForm" class="hidden">@csrf</form>

    <x-modal name="confirm-submit" title="Submit your quiz?" maxWidth="md">
        <div class="grid grid-cols-3 gap-2 text-center">
            <div class="rounded-2xl bg-brand-50 p-3"><p class="text-2xl font-extrabold text-brand-800 tabular-nums" x-text="answeredCount"></p><p class="text-xs text-slate-700">Answered</p></div>
            <div class="rounded-2xl bg-slate-100 p-3"><p class="text-2xl font-extrabold text-navy-900 tabular-nums" x-text="unansweredCount"></p><p class="text-xs text-slate-700">Unanswered</p></div>
            <div class="rounded-2xl bg-amber-50 p-3"><p class="text-2xl font-extrabold text-amber-900 tabular-nums" x-text="flaggedCount"></p><p class="text-xs text-slate-700">Flagged</p></div>
        </div>
        <p class="mt-4 text-sm text-slate-700">
            You have answered <strong x-text="answeredCount"></strong> of <strong x-text="total"></strong> questions.
            <template x-if="unansweredCount > 0"><span><strong x-text="unansweredCount"></strong> unanswered will score zero.</span></template>
            <template x-if="flaggedCount > 0"><span> <strong x-text="flaggedCount"></strong> flagged for review.</span></template>
        </p>
        <p x-show="warnedUnsaved && unsavedCount > 0" x-cloak class="mt-3 rounded-xl bg-amber-50 p-3 text-sm text-amber-900 ring-1 ring-amber-300">Some answers could not be saved yet (check your connection). Submitting now scores only what was saved.</p>
        <p class="mt-2 text-sm text-slate-600">You cannot change answers after submitting.</p>
        <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button variant="outline" x-on:click="$dispatch('close-modal')">Keep working</x-button>
            <x-button x-on:click="submit()" x-bind:disabled="submitting"><span x-text="submitting ? 'Submitting…' : (warnedUnsaved && unsavedCount > 0 ? 'Submit anyway' : 'Submit now')"></span></x-button>
        </div>
    </x-modal>
</div>
@endsection
