@extends('layouts.app')
@section('title', 'Start · '.$quiz->title)
@section('meta_description', \Illuminate\Support\Str::limit($quiz->description ?? 'Start the quiz', 150))

@section('content')
<div class="container-page py-8 sm:py-12">
    <nav aria-label="Breadcrumb" class="mb-4 text-sm text-slate-600">
        <a href="{{ route('quizzes.index') }}" class="font-medium text-brand-700 hover:underline">Quizzes</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('quizzes.show', $quiz) }}" class="font-medium text-brand-700 hover:underline">{{ $quiz->title }}</a>
        <span aria-hidden="true">/</span> <span class="text-slate-700">Start</span>
    </nav>

    <div class="mx-auto max-w-lg">
        <x-card class="!rounded-3xl shadow-lift">
            <div class="flex items-center gap-2">
                <x-badge type="free" />
                <x-badge variant="neutral">{{ $quiz->type->label() }}</x-badge>
            </div>
            <h1 class="mt-4 text-2xl font-extrabold sm:text-3xl">{{ $quiz->title }}</h1>

            <ul class="mt-4 grid gap-2 text-sm text-slate-600">
                @if ($quiz->duration_minutes)
                    <li class="flex items-center gap-2"><x-icon name="clock" class="size-4 text-slate-400" /> Time limit: {{ $quiz->duration_minutes }} minutes — the timer starts as soon as you begin.</li>
                @else
                    <li class="flex items-center gap-2"><x-icon name="clock" class="size-4 text-slate-400" /> No time limit.</li>
                @endif
                <li class="flex items-center gap-2"><x-icon name="check" class="size-4 text-slate-400" /> You will get your score and a downloadable PDF at the end.</li>
            </ul>

            @if ($needsLead)
                <p class="mt-6 text-sm text-slate-600">No account needed. Just tell us who you are to begin — your name and phone number are required.</p>
                <form method="POST" action="{{ route('quizzes.start', $quiz) }}" class="mt-4 space-y-4" x-data="{ busy: false }" x-on:submit="busy = true">
                    @csrf
                    <x-input name="name" label="Full name" required autocomplete="name" />
                    <x-input name="phone" label="Phone number" type="tel" required autocomplete="tel" hint="Bangladeshi mobile, e.g. 01712345678" />
                    <x-input name="email" label="Email address" type="email" hint="Optional" autocomplete="email" />
                    <x-button type="submit" size="lg" block x-bind:disabled="busy">Start quiz <x-icon name="arrow-right" class="size-4" /></x-button>
                </form>
            @else
                <form method="POST" action="{{ route('quizzes.start', $quiz) }}" class="mt-6" x-data="{ busy: false }" x-on:submit="busy = true">
                    @csrf
                    <x-button type="submit" size="lg" block x-bind:disabled="busy">Begin quiz <x-icon name="arrow-right" class="size-4" /></x-button>
                </form>
            @endif
        </x-card>
    </div>
</div>
@endsection
