@props(['quiz', 'locked' => false])
@php
    $count = $quiz->question_limit ? min($quiz->questions_count, $quiz->question_limit) : $quiz->questions_count;
    $pass = rtrim(rtrim((string) $quiz->pass_mark, '0'), '.');
    $accent = $quiz->isFree() ? 'from-emerald-500 to-emerald-400' : ($locked ? 'from-slate-300 to-slate-200' : 'from-gold-500 to-gold-400');
@endphp
<article class="lift group relative flex h-full flex-col overflow-hidden rounded-3xl border border-line bg-white p-5 shadow-card focus-within:ring-2 focus-within:ring-brand-600 {{ $locked ? 'bg-slate-50/60' : '' }}">
    <span class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r {{ $accent }}" aria-hidden="true"></span>
    <div class="mt-1 flex flex-wrap items-center gap-2">
        @if ($quiz->isFree())
            <x-badge type="free"><x-icon name="check" class="size-3.5" /> Free</x-badge>
        @elseif ($locked)
            <x-badge type="locked">Premium &middot; Locked</x-badge>
        @else
            <x-badge type="premium" />
        @endif
        <x-badge variant="neutral">{{ $quiz->type->label() }}</x-badge>
    </div>
    <h3 class="mt-3 text-lg font-extrabold leading-snug text-navy-900">
        <a href="{{ route('quizzes.show', $quiz) }}" class="after:absolute after:inset-0 focus-visible:outline-none">{{ $quiz->title }}</a>
    </h3>
    <p class="mt-1 text-xs font-semibold text-slate-600">{{ $quiz->course?->title }}</p>
    @if ($quiz->description)<p class="mt-2 line-clamp-2 text-sm text-slate-600">{{ $quiz->description }}</p>@endif

    <dl class="mt-4 flex flex-wrap gap-2 text-xs">
        <div class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1.5 text-brand-800"><x-icon name="question" class="size-3.5" /><dt class="sr-only">Questions</dt><dd class="font-bold">{{ $count }} <span class="font-medium">questions</span></dd></div>
        <div class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1.5 text-brand-800"><x-icon name="clock" class="size-3.5" /><dt class="sr-only">Time</dt><dd class="font-bold">{{ $quiz->duration_minutes ? $quiz->duration_minutes.' min' : 'Untimed' }}</dd></div>
        <div class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1.5 text-brand-800"><x-icon name="check" class="size-3.5" /><dt class="sr-only">Pass mark</dt><dd class="font-bold">{{ $pass }}% <span class="font-medium">to pass</span></dd></div>
    </dl>

    <div class="mt-5 flex-1"></div>
    <div class="flex items-center justify-between gap-2 border-t border-line pt-4 text-sm font-bold {{ $locked ? 'text-slate-600' : 'text-brand-700' }}">
        @if ($locked)
            <span class="inline-flex items-center gap-1.5"><x-icon name="lock" class="size-4" /> Buy to unlock{{ $quiz->price ? ' · '.\App\Support\Money::format($quiz->price) : '' }}</span>
        @else
            <span>{{ $quiz->isFree() ? 'Start free quiz' : 'Open quiz' }}</span>
        @endif
        <span class="grid size-8 place-items-center rounded-full {{ $locked ? 'bg-slate-100' : 'bg-brand-50' }} transition group-hover:translate-x-0.5"><x-icon name="arrow-right" class="size-4" /></span>
    </div>
</article>
