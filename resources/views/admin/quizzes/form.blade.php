@extends('layouts.admin')
@php $isNew = ! $quiz->exists; @endphp
@section('title', $isNew ? 'New quiz' : 'Edit quiz')
@section('heading', $isNew ? 'New quiz' : 'Edit: '.$quiz->title)
@section('actions')
    @unless ($isNew)<x-button :href="route('admin.quizzes.questions.index', $quiz)" variant="outline" size="sm">Questions</x-button>@endunless
    <x-button :href="route('admin.quizzes.index')" variant="outline" size="sm">Back</x-button>
@endsection

@section('content')
    <form method="POST" action="{{ $isNew ? route('admin.quizzes.store') : route('admin.quizzes.update', $quiz) }}" class="space-y-6">
        @csrf @unless ($isNew) @method('PUT') @endunless
        <x-card title="Details">
            <p class="mb-4 text-sm text-slate-500">The basics students see first. After saving you'll add the questions.</p>
            <div class="grid gap-5 md:grid-cols-2">
                <x-input name="title" label="Title" :value="$quiz->title" required maxlength="190" hint="The quiz name shown to students, e.g. “CBTA Level 4 Mock Test”." />
                <x-input name="slug" label="URL slug" :value="$quiz->slug" hint="The web address ending, e.g. /quizzes/cbta-level-4. Leave empty and it's made from the title." />
                <div class="md:col-span-2"><x-textarea name="description" label="Description" :value="$quiz->description" rows="3" hint="A short summary of what the quiz covers. Shown on the quiz page before starting." /></div>
            </div>
        </x-card>

        <x-card title="Type and access">
            <p class="mb-4 text-sm text-slate-500">How the quiz behaves and who can take it.</p>
            <div class="grid gap-5 md:grid-cols-3">
                <x-select name="type" label="Type" :options="['practice' => 'Practice', 'mock' => 'Mock test']" :value="$quiz->type" required hint="Practice = casual learning. Mock test = exam-style." />
                <x-select name="access" label="Access" :options="['free' => 'Free (name + phone gate, no login)', 'premium' => 'Premium (paid — buyers only)']" :value="$quiz->access" required hint="Free opens after a name + phone form. Premium needs payment approval." />
                <x-input name="duration_minutes" label="Time limit (minutes)" type="number" min="1" max="600" :value="$quiz->duration_minutes" hint="Auto-submits when time runs out. Leave empty for no time limit." />
                <x-input name="price" label="Price (৳)" type="number" step="0.01" min="0" :value="$quiz->price" hint="How much a student pays. Required for Premium; ignored for Free." />
            </div>
        </x-card>

        <x-card title="Scoring and limits">
            <p class="mb-4 text-sm text-slate-500">How marks are counted and how many times a student may attempt.</p>
            <div class="grid gap-5 md:grid-cols-3">
                <x-input name="pass_mark" label="Pass mark (%)" type="number" step="0.01" min="0" max="100" :value="$quiz->pass_mark" required hint="Score needed to pass, e.g. 50 means 50%." />
                <x-input name="negative_mark" label="Negative marking (per wrong answer)" type="number" step="0.01" min="0" max="10" :value="$quiz->negative_mark" required hint="Marks taken off for each wrong answer. 0 = no penalty." />
                <x-input name="max_attempts" label="Max attempts" type="number" min="1" :value="$quiz->max_attempts" hint="How many times a student can take it. Empty = unlimited." />
                <x-input name="question_limit" label="Questions per attempt" type="number" min="1" :value="$quiz->question_limit" hint="Pick this many at random from the pool. Empty = use every question." />
                <x-input name="sort" label="Order" type="number" min="0" :value="$quiz->sort ?? 0" hint="Lower numbers show first in lists." />
            </div>
            <div class="mt-6 border-t border-line/80 pt-5">
                <p class="mb-3 text-sm font-semibold text-navy-900">Options</p>
                <div class="flex flex-wrap gap-x-8 gap-y-4">
                    <x-admin.toggle name="randomize_questions" label="Shuffle question order" :checked="$quiz->randomize_questions" hint="Each student sees questions in a different order." />
                    <x-admin.toggle name="randomize_options" label="Shuffle answer options" :checked="$quiz->randomize_options" hint="Option A–D appear in a different order each time." />
                    <x-admin.toggle name="leaderboard_enabled" label="Show leaderboard" :checked="$quiz->leaderboard_enabled" hint="Display top scorers on the quiz page." />
                    <x-admin.toggle name="is_published" label="Published" :checked="$quiz->is_published" hint="Off = draft, hidden from students." />
                </div>
            </div>
        </x-card>

        <x-admin.form-actions><x-button type="submit">{{ $isNew ? 'Create quiz' : 'Save changes' }}</x-button><x-button :href="route('admin.quizzes.index')" variant="ghost">Cancel</x-button></x-admin.form-actions>
    </form>
@endsection
