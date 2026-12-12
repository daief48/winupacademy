@extends('layouts.admin')
@section('title', 'Questions: '.$quiz->title)
@section('heading', 'Questions: '.$quiz->title)
@section('actions')
    <x-button :href="route('admin.quizzes.questions.import', $quiz)" variant="outline" size="sm">Import CSV</x-button>
    <x-button :href="route('admin.quizzes.edit', $quiz)" variant="outline" size="sm">Quiz settings</x-button>
    <x-button :href="route('admin.quizzes.questions.create', $quiz)" size="sm"><x-icon name="plus" class="size-4" /> New question</x-button>
@endsection

@section('content')
    <x-card title="Quick add (single answer, four options)">
        <form method="POST" action="{{ route('admin.quizzes.questions.store', $quiz) }}" class="grid gap-3 md:grid-cols-2">
            @csrf
            <input type="hidden" name="type" value="single"><input type="hidden" name="marks" value="1"><input type="hidden" name="is_active" value="1">
            <div class="md:col-span-2"><x-textarea name="text" label="Question" rows="2" required /></div>
            @for ($i = 0; $i < 4; $i++)
                <div class="flex items-center gap-2">
                    <input type="radio" name="correct[]" value="{{ $i }}" @checked($i === 0) aria-label="Option {{ $i + 1 }} is correct" class="size-4 text-brand-600">
                    <input type="text" name="options[{{ $i }}][text]" maxlength="500" placeholder="Option {{ $i + 1 }}" aria-label="Option {{ $i + 1 }} text" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            @endfor
            <x-input name="topic" label="Topic" maxlength="120" :value="request('topic')" />
            <div class="self-end"><x-button type="submit">Add question</x-button></div>
            <p class="text-xs text-slate-500 md:col-span-2">Select the radio button beside the correct option. Use "New question" for multiple-answer or true/false questions, explanations and marks.</p>
        </form>
        @if ($errors->has('options') || $errors->has('text'))<div class="mt-2"><x-error for="options" /><x-error for="text" /></div>@endif
    </x-card>

    <x-admin.search placeholder="Search question text" :filters="[
        ['name' => 'type', 'label' => 'Type', 'options' => ['single' => 'Single', 'multiple' => 'Multiple', 'true_false' => 'True / false']],
        ['name' => 'topic', 'label' => 'Topic', 'options' => $topics->mapWithKeys(fn ($t) => [$t => $t])->all()],
    ]" />

    @if ($questions->isEmpty())
        <x-empty-state title="No questions yet" description="Add questions one at a time or import a CSV." icon="question" />
    @else
        <form method="POST" action="{{ route('admin.quizzes.questions.reorder', $quiz) }}">
            @csrf @method('PATCH')
            <x-admin.table>
                <x-slot:head><th class="w-24">Order</th><th>Question</th><th>Type</th><th>Topic</th><th>Marks</th><th>Status</th><th class="text-right">Actions</th></x-slot:head>
                @foreach ($questions as $question)
                    <tr>
                        <td><label class="sr-only" for="order-{{ $question->id }}">Order</label>
                            <input id="order-{{ $question->id }}" type="number" min="0" name="order[{{ $question->id }}]" value="{{ $question->sort }}" class="w-20 rounded-lg border border-slate-300 px-2 py-1 text-sm"></td>
                        <td class="max-w-md"><p class="line-clamp-2 text-navy-900">{{ $question->text }}</p><p class="text-xs text-slate-500">{{ $question->options->count() }} options, {{ $question->options->where('is_correct', true)->count() }} correct</p></td>
                        <td>{{ $question->type->label() }}</td>
                        <td>{{ $question->topic ?? '-' }}</td>
                        <td>{{ rtrim(rtrim((string) $question->marks, '0'), '.') }}</td>
                        <td><x-badge :variant="$question->is_active ? 'success' : 'neutral'">{{ $question->is_active ? 'Active' : 'Hidden' }}</x-badge></td>
                        <td class="space-x-1 text-right whitespace-nowrap">
                            <a href="{{ route('admin.questions.edit', $question) }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">Edit</a>
                            <button type="submit" form="del-q-{{ $question->id }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-red-700 hover:bg-red-50">Delete</button>
                        </td>
                    </tr>
                @endforeach
            </x-admin.table>
            <div class="mt-3"><x-button type="submit" variant="secondary" size="sm">Save order</x-button></div>
        </form>
        @foreach ($questions as $question)
            <form id="del-q-{{ $question->id }}" method="POST" action="{{ route('admin.questions.destroy', $question) }}" x-data x-on:submit="if (! confirm('Delete this question? Past attempts keep their copy.')) $event.preventDefault()">@csrf @method('DELETE')</form>
        @endforeach
        {{ $questions->links() }}
    @endif
@endsection
