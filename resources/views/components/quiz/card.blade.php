@props(['quiz', 'locked' => false])
@php
    $count = $quiz->question_limit ? min($quiz->questions_count, $quiz->question_limit) : $quiz->questions_count;
    $pass = rtrim(rtrim((string) $quiz->pass_mark, '0'), '.');
@endphp
<article class="group relative flex h-full flex-col rounded-2xl border border-slate-200/70 bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:shadow-pop">
    <div class="flex flex-wrap items-center gap-2">
        @if ($quiz->isFree())
            <x-badge type="free" />
        @elseif ($locked)
            <x-badge type="locked">Premium &middot; Locked</x-badge>
        @else
            <x-badge type="premium" />
        @endif
        <x-badge variant="neutral">{{ $quiz->type->label() }}</x-badge>
    </div>
    <h3 class="mt-3 text-lg font-bold leading-snug text-navy-900">
        <a href="{{ route('quizzes.show', $quiz) }}" class="after:absolute after:inset-0 relative focus-visible:outline-none">{{ $quiz->title }}</a>
    </h3>
    <p class="mt-1 text-xs font-medium text-slate-500">{{ $quiz->course?->title }}</p>
    @if ($quiz->description)<p class="mt-2 line-clamp-2 text-sm text-slate-600">{{ $quiz->description }}</p>@endif

    <dl class="mt-4 grid grid-cols-3 gap-2 text-center text-xs">
        <div class="rounded-lg bg-slate-50 px-2 py-2"><dt class="text-slate-500">Questions</dt><dd class="mt-0.5 text-sm font-bold text-navy-900">{{ $count }}</dd></div>
        <div class="rounded-lg bg-slate-50 px-2 py-2"><dt class="text-slate-500">Time</dt><dd class="mt-0.5 text-sm font-bold text-navy-900">{{ $quiz->duration_minutes ? $quiz->duration_minutes.' min' : 'Untimed' }}</dd></div>
        <div class="rounded-lg bg-slate-50 px-2 py-2"><dt class="text-slate-500">Pass mark</dt><dd class="mt-0.5 text-sm font-bold text-navy-900">{{ $pass }}%</dd></div>
    </dl>

    <div class="mt-5 flex-1"></div>
    <div class="flex items-center justify-between gap-2 text-sm font-semibold {{ $locked ? 'text-slate-600' : 'text-brand-700' }}">
        @if ($locked)
            <span class="inline-flex items-center gap-1.5"><x-icon name="lock" class="size-4" /> Unlock with the course</span>
        @else
            <span>{{ $quiz->isFree() ? 'Start free quiz' : 'Open quiz' }}</span>
        @endif
        <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-0.5" />
    </div>
</article>
