@extends('layouts.dashboard')
@section('title', 'My courses')
@section('heading', 'My courses')

@section('content')
@if ($courses->isEmpty())
    <x-empty-state title="No courses available yet" description="Check back soon." />
@endif
<div class="grid gap-6 md:grid-cols-2">
    @foreach ($courses as $course)
        <x-card :title="$course->title" class="h-full">
            <x-slot:header><x-badge :type="$course->is_premium ? 'premium' : 'locked'">{{ $course->is_premium ? 'Enrolled' : 'Not enrolled' }}</x-badge></x-slot:header>
            @if ($course->subtitle)<p class="text-sm text-slate-600">{{ $course->subtitle }}</p>@endif
            @if ($course->is_premium)
                <x-student.progress-bar :percent="$course->progress['percent']" :label="'Progress in '.$course->title" class="mt-4" />
                <p class="mt-1 text-sm text-slate-600">{{ $course->progress['done'] }} of {{ $course->progress['total'] }} lessons completed ({{ $course->progress['percent'] }}%)</p>
                <div class="mt-4"><x-button :href="route('dashboard.course', $course)">Open course</x-button></div>
            @else
                <p class="mt-4 text-sm text-slate-600">{{ $course->lessons_count }} lessons. Preview lessons are free; the rest unlock with Premium.</p>
                <div class="mt-4 flex flex-wrap gap-3">
                    <x-button :href="route('checkout.show', $course)" variant="amber">Upgrade to Premium</x-button>
                    <x-button :href="route('dashboard.course', $course)" variant="outline">View outline</x-button>
                </div>
            @endif
        </x-card>
    @endforeach
</div>
@endsection
