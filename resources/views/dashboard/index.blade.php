@extends('layouts.app')
@section('title', 'My quizzes')

@section('content')
<div class="container-page py-8 sm:py-12">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold text-navy-900">My quizzes</h1>
            <p class="mt-1 text-sm text-slate-600">Welcome back, {{ $user->name }}. Your purchased quizzes and recent results.</p>
        </div>
        <x-button :href="route('quizzes.index')" variant="outline" size="sm">Browse all quizzes <x-icon name="arrow-right" class="size-4" /></x-button>
    </header>

    {{-- Purchased (paid) quizzes --}}
    <section class="mt-8">
        <h2 class="text-lg font-bold text-navy-900">Purchased quizzes</h2>
        @if ($owned->isEmpty())
            <x-card class="mt-3 text-center text-sm text-slate-600">
                You have not purchased any paid quizzes yet.
                <a href="{{ route('quizzes.index') }}" class="font-semibold text-brand-700 hover:underline">Browse quizzes</a>.
            </x-card>
        @else
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                @foreach ($owned as $access)
                    <x-card class="flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <p class="truncate font-bold text-navy-900">{{ $access->quiz->title }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">Unlimited attempts</p>
                        </div>
                        <x-button :href="route('quizzes.start.form', $access->quiz)" size="sm">Start <x-icon name="arrow-right" class="size-4" /></x-button>
                    </x-card>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Recent attempts --}}
    <section class="mt-10">
        <h2 class="text-lg font-bold text-navy-900">Recent attempts</h2>
        @if ($attempts->isEmpty())
            <x-card class="mt-3 text-center text-sm text-slate-600">No attempts yet. Pick a quiz above to get started.</x-card>
        @else
            <div class="mt-3 space-y-3">
                @foreach ($attempts as $attempt)
                    <x-card class="flex flex-wrap items-center justify-between gap-4">
                        <div class="min-w-0">
                            <p class="truncate font-bold text-navy-900">{{ $attempt->quiz->title }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                @if ($attempt->isInProgress())
                                    In progress
                                @else
                                    Scored {{ number_format((float) $attempt->percentage, 0) }}% · {{ optional($attempt->submitted_at)->format('d M Y') }}
                                @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($attempt->isInProgress())
                                <x-button :href="route('attempts.show', $attempt)" size="sm">Resume</x-button>
                            @else
                                <x-button :href="route('attempts.result', $attempt)" variant="outline" size="sm">Result</x-button>
                                <x-button :href="route('attempts.pdf', $attempt)" variant="ghost" size="sm"><x-icon name="download" class="size-4" /> PDF</x-button>
                            @endif
                        </div>
                    </x-card>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
