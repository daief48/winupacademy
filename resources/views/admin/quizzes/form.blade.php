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
            <div class="grid gap-5 md:grid-cols-2">
                <x-input name="title" label="Title" :value="$quiz->title" required maxlength="190" />
                <x-input name="slug" label="URL slug" :value="$quiz->slug" hint="Leave empty to generate from the title." />
                <x-select name="course_id" label="Course (optional)" :options="$courses" :value="$quiz->course_id" placeholder="No course — standalone quiz" hint="Leave empty for a standalone quiz." />
                <x-select name="module_id" label="Module (optional)" :options="$modules" :value="$quiz->module_id" placeholder="No module" hint="Only for a course quiz; must belong to the chosen course." />
                <div class="md:col-span-2"><x-textarea name="description" label="Description" :value="$quiz->description" rows="3" /></div>
            </div>
        </x-card>

        <x-card title="Type and access">
            <div class="grid gap-5 md:grid-cols-3">
                <x-select name="type" label="Type" :options="['practice' => 'Practice', 'mock' => 'Mock test']" :value="$quiz->type" required />
                <x-select name="access" label="Access" :options="['free' => 'Free (name + phone gate, no login)', 'premium' => 'Premium (paid — buyers only)']" :value="$quiz->access" required />
                <x-input name="duration_minutes" label="Time limit (minutes)" type="number" min="1" max="600" :value="$quiz->duration_minutes" hint="Empty = untimed." />
                <x-input name="price" label="Price (৳)" type="number" step="0.01" min="0" :value="$quiz->price" hint="Required for Premium; ignored for Free." />
            </div>
        </x-card>

        <x-card title="Scoring and limits">
            <div class="grid gap-5 md:grid-cols-3">
                <x-input name="pass_mark" label="Pass mark (%)" type="number" step="0.01" min="0" max="100" :value="$quiz->pass_mark" required />
                <x-input name="negative_mark" label="Negative marking (per wrong answer)" type="number" step="0.01" min="0" max="10" :value="$quiz->negative_mark" required hint="0 = none." />
                <x-input name="max_attempts" label="Max attempts" type="number" min="1" :value="$quiz->max_attempts" hint="Empty = unlimited (free-tier limits still apply)." />
                <x-input name="question_limit" label="Questions per attempt" type="number" min="1" :value="$quiz->question_limit" hint="Empty = all active questions." />
                <x-input name="sort" label="Order" type="number" min="0" :value="$quiz->sort ?? 0" />
            </div>
            <div class="mt-5 flex flex-wrap gap-x-8 gap-y-3">
                <x-admin.toggle name="randomize_questions" label="Randomise question order" :checked="$quiz->randomize_questions" />
                <x-admin.toggle name="randomize_options" label="Randomise answer options" :checked="$quiz->randomize_options" />
                <x-admin.toggle name="leaderboard_enabled" label="Show leaderboard" :checked="$quiz->leaderboard_enabled" />
                <x-admin.toggle name="is_published" label="Published" :checked="$quiz->is_published" />
            </div>
        </x-card>

        <x-admin.form-actions><x-button type="submit">{{ $isNew ? 'Create quiz' : 'Save changes' }}</x-button><x-button :href="route('admin.quizzes.index')" variant="ghost">Cancel</x-button></x-admin.form-actions>
    </form>
@endsection
