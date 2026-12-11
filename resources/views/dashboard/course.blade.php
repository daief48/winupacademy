@extends('layouts.dashboard')
@section('title', $course->title)
@section('heading', $course->title)

@section('content')
@if ($premium)
    <x-card>
        <x-student.progress-bar :percent="$progress['percent']" label="Course progress" />
        <p class="mt-1 text-sm text-slate-600">{{ $progress['done'] }} of {{ $progress['total'] }} lessons completed ({{ $progress['percent'] }}%)</p>
        @if ($progress['next'])
            <div class="mt-3"><x-button :href="route('lessons.show', [$course, $progress['next']])" size="sm">Continue: {{ $progress['next']->title }}</x-button></div>
        @endif
    </x-card>
@else
    <x-alert type="info" title="Preview mode">
        Lessons marked Preview are open to you. The rest are part of Premium.
        <a class="font-semibold underline" href="{{ route('checkout.show', $course) }}">Upgrade to unlock everything</a>.
    </x-alert>
@endif

@foreach ($course->modules as $module)
    <x-card :title="$module->title">
        @if ($module->description)<p class="mb-3 text-sm text-slate-600">{{ $module->description }}</p>@endif
        <ul class="divide-y divide-slate-100">
            @foreach ($module->lessons as $lesson)
                @php
                    $lesson->setRelation('module', $module->setRelation('course', $course));
                    $open = $access->canViewLesson($user, $lesson);
                    $done = in_array($lesson->id, $completed, true);
                @endphp
                <li class="flex items-center justify-between gap-3 py-2.5">
                    <div class="flex min-w-0 items-center gap-3">
                        @if ($done)<span class="text-emerald-600" title="Completed"><x-icon name="check" class="size-5" /><span class="sr-only">Completed</span></span>
                        @elseif (! $open)<span class="text-slate-400"><x-icon name="lock" class="size-5" /><span class="sr-only">Locked</span></span>
                        @else<span class="size-5"></span>@endif
                        @if ($open)
                            <a href="{{ route('lessons.show', [$course, $lesson]) }}" class="min-w-0 truncate font-medium text-navy-900 hover:text-brand-700">{{ $lesson->title }}</a>
                        @else
                            <span class="min-w-0 truncate text-slate-500">{{ $lesson->title }}</span>
                        @endif
                    </div>
                    <div class="flex shrink-0 items-center gap-2 text-xs text-slate-500">
                        @if ($lesson->is_preview)<x-badge variant="info">Preview</x-badge>@endif
                        @if ($lesson->duration_minutes)<span>{{ $lesson->duration_minutes }} min</span>@endif
                    </div>
                </li>
            @endforeach
        </ul>
        @if ($module->quizzes->isNotEmpty())
            <div class="mt-3 border-t border-slate-100 pt-3">
                <p class="text-sm font-semibold text-navy-900">Module quizzes</p>
                <ul class="mt-1 space-y-1 text-sm">
                    @foreach ($module->quizzes as $quiz)
                        <li><a class="text-brand-700 hover:underline" href="{{ route('quizzes.show', $quiz) }}">{{ $quiz->title }}</a>
                            @if (! $quiz->isFree())<x-badge type="premium" class="ml-1" />@else<x-badge type="free" class="ml-1" />@endif</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </x-card>
@endforeach
@endsection
