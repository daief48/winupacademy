@extends('layouts.admin')
@section('title', 'Quizzes')
@section('heading', 'Quizzes')
@section('actions')<x-button :href="route('admin.quizzes.create')" size="sm"><x-icon name="plus" class="size-4" /> New quiz</x-button>@endsection

@section('content')
    <x-admin.search placeholder="Search quizzes by title" :filters="[
        ['name' => 'course', 'label' => 'Course', 'options' => $courses],
        ['name' => 'type', 'label' => 'Type', 'options' => ['practice' => 'Practice', 'mock' => 'Mock test']],
        ['name' => 'access', 'label' => 'Access', 'options' => ['free' => 'Free', 'premium' => 'Premium']],
        ['name' => 'status', 'label' => 'Status', 'options' => ['published' => 'Published', 'draft' => 'Draft']],
    ]" />

    @if ($quizzes->isEmpty())
        <x-empty-state title="No quizzes found" icon="clipboard"><x-button :href="route('admin.quizzes.create')">New quiz</x-button></x-empty-state>
    @else
        <x-admin.table>
            <x-slot:head><th>Quiz</th><th>Type</th><th>Access</th><th>Questions</th><th>Attempts</th><th>Status</th><th class="text-right">Actions</th></x-slot:head>
            @foreach ($quizzes as $quiz)
                <tr>
                    <td class="font-medium text-navy-900">{{ $quiz->title }}<p class="text-xs font-normal text-slate-500">{{ $quiz->course?->title }}</p></td>
                    <td>{{ $quiz->type->label() }}@if ($quiz->duration_minutes) <span class="text-xs text-slate-500">({{ $quiz->duration_minutes }} min)</span>@endif</td>
                    <td><x-badge :type="$quiz->access->value" /></td>
                    <td>{{ $quiz->questions_count }}</td>
                    <td>{{ $quiz->submitted_attempts_count }}</td>
                    <td><x-badge :variant="$quiz->is_published ? 'success' : 'neutral'">{{ $quiz->is_published ? 'Published' : 'Draft' }}</x-badge></td>
                    <td class="space-x-1 text-right whitespace-nowrap">
                        <a href="{{ route('admin.quizzes.questions.index', $quiz) }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">Questions</a>
                        <a href="{{ route('admin.analytics', ['quiz' => $quiz->id]) }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">Analytics</a>
                        <a href="{{ route('admin.quizzes.edit', $quiz) }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">Edit</a>
                        <x-admin.delete :action="route('admin.quizzes.destroy', $quiz)" :message="'Delete the quiz '.$quiz->title.'? Past attempts are kept.'" />
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        {{ $quizzes->links() }}
    @endif
@endsection
