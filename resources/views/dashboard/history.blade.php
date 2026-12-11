@extends('layouts.dashboard')
@section('title', 'Quiz history')
@section('heading', 'Quiz history')

@section('content')
@if ($best->isNotEmpty())
    <p class="text-sm text-slate-600">Best scores are tracked per quiz. Your best across all quizzes: <strong>{{ $best->max() }}%</strong>.</p>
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
