@extends('layouts.dashboard')
@section('title', 'Quiz history')
@section('heading', 'Quiz history')

@section('content')
@if ($best->isNotEmpty())
    <p class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-sm text-slate-700 shadow-card ring-1 ring-line"><x-icon name="star" class="size-4 text-gold-700" /> Best scores are tracked per quiz. Your best across all quizzes: <strong class="text-navy-900">{{ $best->max() }}%</strong>.</p>
@endif
<x-card :padding="false">
    @if ($attempts->isEmpty())
        <div class="p-6"><x-empty-state title="No attempts yet" description="Your quiz attempts will be listed here."><x-button :href="route('quizzes.index')">Browse quizzes</x-button></x-empty-state></div>
    @else
        <div class="p-3 sm:p-4">@include('dashboard.partials.attempts', ['attempts' => $attempts])</div>
        <div class="border-t border-slate-100 p-4">{{ $attempts->links() }}</div>
    @endif
</x-card>
@endsection
