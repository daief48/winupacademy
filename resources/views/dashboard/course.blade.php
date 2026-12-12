@extends('layouts.dashboard')
@section('title', $course->title)
@section('heading', $course->title)

@section('content')
@if ($premium)
    <section class="on-dark bg-aurora relative overflow-hidden rounded-[2rem] p-6 text-white shadow-lift sm:p-8">
        <x-aurora :grid="true" :blobs="false" :noise="true" />
        <div class="relative">
            <p class="text-xs font-bold tracking-widest text-sky-glow uppercase">Your progress</p>
            <x-student.progress-bar :percent="$progress['percent']" label="Course progress" tone="dark" class="mt-3 max-w-xl" />
            <p class="mt-2 text-sm text-slate-300">{{ $progress['done'] }} of {{ $progress['total'] }} lessons completed ({{ $progress['percent'] }}%)</p>
            @if ($progress['next'])
                <div class="mt-4"><x-button :href="route('lessons.show', [$course, $progress['next']])" variant="amber">Continue: {{ $progress['next']->title }} <x-icon name="arrow-right" class="size-4" /></x-button></div>
            @endif
        </div>
    </section>
@else
    <x-alert type="info" title="Preview mode">
        Lessons marked Preview are open to you. The rest are part of Premium.
        <a class="font-semibold underline" href="{{ route('checkout.show', $course) }}">Upgrade to unlock everything</a>.
    </x-alert>
@endif

@foreach ($course->modules as $module)
    <x-card :title="$module->title">
        <x-slot:header><span class="text-xs font-semibold text-slate-600">Module {{ $loop->iteration }}</span></x-slot:header>
        @if ($module->description)<p class="mb-3 text-sm text-slate-600">{{ $module->description }}</p>@endif
        <ul class="space-y-1.5">
            @foreach ($module->lessons as $lesson)
                @php
                    $lesson->setRelation('module', $module->setRelation('course', $course));
                    $open = $access->canViewLesson($user, $lesson);
                    $done = in_array($lesson->id, $completed, true);
                @endphp
                <li class="flex items-center justify-between gap-3 rounded-xl px-3 py-2.5 {{ $open ? 'hover:bg-brand-50' : 'bg-slate-50/70' }}">
                    <div class="flex min-w-0 items-center gap-3">
                        @if ($done)<span class="grid size-7 shrink-0 place-items-center rounded-full bg-emerald-100 text-emerald-700" title="Completed"><x-icon name="check" class="size-4" /><span class="sr-only">Completed</span></span>
                        @elseif (! $open)<span class="grid size-7 shrink-0 place-items-center rounded-full bg-slate-200 text-slate-600"><x-icon name="lock" class="size-4" /><span class="sr-only">Locked</span></span>
                        @else<span class="size-7 shrink-0 rounded-full border-2 border-brand-200" aria-hidden="true"></span>@endif
                        @if ($open)
                            <a href="{{ route('lessons.show', [$course, $lesson]) }}" class="min-w-0 truncate font-semibold text-navy-900 hover:text-brand-700">{{ $lesson->title }}</a>
                        @else
                            <span class="min-w-0 truncate text-slate-600">{{ $lesson->title }}</span>
                        @endif
                    </div>
                    <div class="flex shrink-0 items-center gap-2 text-xs text-slate-600">
                        @if ($lesson->is_preview)<x-badge variant="info">Preview</x-badge>@endif
                        @if ($lesson->duration_minutes)<span>{{ $lesson->duration_minutes }} min</span>@endif
                    </div>
                </li>
            @endforeach
        </ul>
        @if ($module->quizzes->isNotEmpty())
            <div class="mt-4 border-t border-line pt-4">
                <p class="text-sm font-bold text-navy-900">Module quizzes</p>
                <ul class="mt-2 space-y-1.5 text-sm">
                    @foreach ($module->quizzes as $quiz)
                        <li class="flex items-center gap-2"><x-icon name="clipboard" class="size-4 text-brand-600" /><a class="font-semibold text-brand-700 hover:underline" href="{{ route('quizzes.show', $quiz) }}">{{ $quiz->title }}</a>
                            @if (! $quiz->isFree())<x-badge type="premium" class="ml-1" />@else<x-badge type="free" class="ml-1" />@endif</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </x-card>
@endforeach
@endsection
