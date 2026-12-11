@extends('layouts.app')
@section('title', $quiz->title.' (in progress)')
@section('main_class', 'flex-1 bg-slate-50')

@section('content')
@php
    $config = [
        'uuid' => $attempt->uuid,
        'ids' => collect($items)->pluck('id')->all(),
        'answers' => $answers,
        'remaining' => $remaining,
        'answerUrl' => route('attempts.answer', $attempt),
    ];
@endphp
<div x-data="quizRunner(@js($config))" x-on:keydown.alt.right.window.prevent="next()" x-on:keydown.alt.left.window.prevent="prev()" class="pb-24">
    {{-- Sticky progress and timer bar --}}
    <div class="sticky top-16 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="container-page flex items-center gap-3 py-3 sm:gap-5">
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-bold text-navy-900">{{ $quiz->title }}</p>
                <div class="mt-1.5 flex items-center gap-3">
                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-label="Questions answered" aria-valuemin="0" :aria-valuemax="total" :aria-valuenow="answeredCount">
                        <div class="h-full rounded-full bg-brand-600 transition-all" :style="`width:${progress}%`"></div>
                    </div>
                    <span class="shrink-0 text-xs font-medium text-slate-600"><span x-text="answeredCount"></span>/<span x-text="total"></span> answered</span>
                </div>
            </div>
            <template x-if="remaining !== null">
                <div role="timer" aria-live="off" aria-label="Time remaining"
                    class="flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-bold tabular-nums ring-1 ring-inset"
                    :class="urgent ? 'bg-red-50 text-red-700 ring-red-200' : (warning ? 'bg-amber-50 text-amber-800 ring-amber-200' : 'bg-slate-100 text-navy-900 ring-slate-200')">
                    <x-icon name="clock" class="size-4" /> <span x-text="clock"></span>
                </div>
            </template>
            <x-button class="shrink-0" size="sm" x-on:click="$dispatch('open-modal', 'confirm-submit')" x-bind:disabled="submitting">Submit</x-button>
        </div>
    </div>

    <div class="sr-only" role="status" aria-live="polite" x-text="announce"></div>

    <div class="container-page mt-6 grid gap-6 lg:grid-cols-[1fr_17rem]">
        <section aria-label="Question">
            @foreach ($items as $i => $item)
                <div x-show="index === {{ $i }}" @if ($i > 0) x-cloak @endif class="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-card sm:p-7">
                    <div class="flex items-center justify-between gap-3 text-xs font-semibold text-slate-500">
                        <span>Question {{ $i + 1 }} of {{ count($items) }}</span>
                        <span>{{ $item['marks'] }} {{ $item['marks'] === '1' ? 'mark' : 'marks' }}</span>
                    </div>
                    <h2 id="qh-{{ $i }}" tabindex="-1" class="mt-3 text-lg leading-snug font-bold whitespace-pre-line text-navy-900 outline-none sm:text-xl">{{ $item['text'] }}</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ ['single' => 'Choose one answer.', 'multiple' => 'Select all that apply. You need every correct option and no wrong one.', 'true_false' => 'Choose true or false.'][$item['type']] ?? '' }}
                    </p>

                    <fieldset class="mt-5">
                        <legend class="sr-only">Answer options for question {{ $i + 1 }}</legend>
                        <div class="grid gap-3">
                            @foreach ($item['options'] as $option)
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 text-slate-800 transition hover:border-brand-600 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-600">
                                    <input type="{{ $item['type'] === 'multiple' ? 'checkbox' : 'radio' }}" name="q{{ $item['id'] }}" value="{{ $option['id'] }}"
                                        class="mt-1 size-4 shrink-0 accent-brand-600"
                                        :checked="isSelected({{ $item['id'] }}, {{ $option['id'] }})"
                                        x-on:change="choose({{ $item['id'] }}, {{ $option['id'] }}, '{{ $item['type'] === 'multiple' ? 'multiple' : 'single' }}', $event.target.checked)">
                                    <span class="text-base">{{ $option['text'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 text-sm">
                        <div class="flex items-center gap-4">
                            <button type="button" class="font-semibold text-slate-600 hover:text-brand-700 disabled:opacity-40" x-on:click="clear({{ $item['id'] }})" :disabled="!(answers[{{ $item['id'] }}] || []).length">Clear answer</button>
                            <button type="button" class="font-semibold hover:text-amber-700" :class="flags[{{ $item['id'] }}] ? 'text-amber-700' : 'text-slate-600'" :aria-pressed="!!flags[{{ $item['id'] }}]" x-on:click="toggleFlag({{ $item['id'] }})">
                                <span x-text="flags[{{ $item['id'] }}] ? 'Flagged for review' : 'Flag for review'"></span>
                            </button>
                        </div>
                        <p class="text-xs text-slate-500" aria-live="off">
                            <span x-show="saveState === 'saving'">Saving…</span>
                            <span x-show="saveState === 'saved'" x-cloak class="text-emerald-700">All changes saved</span>
                            <span x-show="saveState === 'error'" x-cloak class="font-semibold text-red-700" x-text="saveMessage"></span>
                        </p>
                    </div>
                </div>
            @endforeach

            <div class="mt-4 flex items-center justify-between gap-3">
                <x-button variant="outline" x-on:click="prev()" x-bind:disabled="index === 0">&larr; Previous</x-button>
                <template x-if="index < total - 1"><x-button x-on:click="next()">Next &rarr;</x-button></template>
                <template x-if="index === total - 1"><x-button variant="navy" x-on:click="$dispatch('open-modal', 'confirm-submit')">Review &amp; submit</x-button></template>
            </div>
        </section>

        <aside aria-label="Question palette" class="lg:sticky lg:top-40 lg:self-start">
            <div class="rounded-2xl border border-slate-200/70 bg-white p-4 shadow-card">
                <h2 class="text-sm font-bold text-navy-900">Questions</h2>
                <div class="mt-3 grid grid-cols-5 gap-2 sm:grid-cols-8 lg:grid-cols-5">
                    <template x-for="(id, i) in ids" :key="id">
                        <button type="button" x-on:click="go(i)" :aria-label="paletteLabel(i)" :aria-current="index === i ? 'true' : null"
                            class="relative grid aspect-square place-items-center rounded-lg text-sm font-semibold ring-1 ring-inset transition"
                            :class="[index === i ? 'ring-2 ring-navy-900' : '', (answers[id] || []).length ? 'bg-brand-600 text-white ring-brand-600' : 'bg-white text-slate-700 ring-slate-300 hover:ring-brand-600']">
                            <span x-text="i + 1"></span>
                            <span x-show="flags[id]" x-cloak class="absolute -top-1 -right-1 size-3 rounded-full bg-amber-400 ring-2 ring-white"></span>
                        </button>
                    </template>
                </div>
                <dl class="mt-4 space-y-1 text-xs text-slate-600">
                    <div class="flex items-center gap-2"><span class="size-3 rounded bg-brand-600"></span> Answered</div>
                    <div class="flex items-center gap-2"><span class="size-3 rounded bg-white ring-1 ring-slate-300"></span> Not answered</div>
                    <div class="flex items-center gap-2"><span class="size-3 rounded-full bg-amber-400"></span> Flagged</div>
                </dl>
                <p class="mt-3 hidden text-xs text-slate-500 lg:block">Tip: Alt + arrow keys move between questions.</p>
            </div>
        </aside>
    </div>

    <form method="POST" action="{{ route('attempts.submit', $attempt) }}" x-ref="submitForm" class="hidden">@csrf</form>

    <x-modal name="confirm-submit" title="Submit your quiz?" maxWidth="md">
        <p class="text-sm text-slate-700">
            You have answered <strong x-text="answeredCount"></strong> of <strong x-text="total"></strong> questions.
            <template x-if="unansweredCount > 0"><span><strong x-text="unansweredCount"></strong> unanswered will score zero.</span></template>
            <template x-if="flaggedCount > 0"><span> <strong x-text="flaggedCount"></strong> flagged for review.</span></template>
        </p>
        <p x-show="warnedUnsaved && unsavedCount > 0" x-cloak class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Some answers could not be saved yet (check your connection). Submitting now scores only what was saved.</p>
        <p class="mt-2 text-sm text-slate-500">You cannot change answers after submitting.</p>
        <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button variant="outline" x-on:click="$dispatch('close-modal')">Keep working</x-button>
            <x-button x-on:click="submit()" x-bind:disabled="submitting"><span x-text="submitting ? 'Submitting…' : (warnedUnsaved && unsavedCount > 0 ? 'Submit anyway' : 'Submit now')"></span></x-button>
        </div>
    </x-modal>
</div>
@endsection
