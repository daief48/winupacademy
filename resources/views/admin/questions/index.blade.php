@extends('layouts.admin')
@section('title', 'Questions: '.$quiz->title)
@section('heading', 'Questions: '.$quiz->title)
@section('actions')
    <x-button :href="route('admin.quizzes.questions.import', $quiz)" variant="outline" size="sm">Import CSV</x-button>
    <x-button :href="route('admin.quizzes.edit', $quiz)" variant="outline" size="sm">Quiz settings</x-button>
    <x-button :href="route('admin.quizzes.questions.create', $quiz)" size="sm"><x-icon name="plus" class="size-4" /> New question</x-button>
@endsection

@section('content')
    @php
        $bulkInitial = collect(old('questions', []))->map(fn ($q) => [
            'text' => $q['text'] ?? '',
            'options' => array_pad(array_slice(array_values($q['options'] ?? []), 0, 4), 4, ''),
            'correct' => (int) ($q['correct'] ?? 0),
            'explanation' => $q['explanation'] ?? '',
        ])->values()->all();
        if (empty($bulkInitial)) {
            $bulkInitial = [['text' => '', 'options' => ['', '', '', ''], 'correct' => 0, 'explanation' => '']];
        }
        $bulkErrors = collect($errors->getMessages())->filter(fn ($m, $k) => $k === 'topic' || str_starts_with($k, 'questions'))->flatten();
    @endphp
    <x-card title="Quick add questions (single answer, four options)">
        @if ($bulkErrors->isNotEmpty())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                @foreach ($bulkErrors as $e)<p>{{ $e }}</p>@endforeach
            </div>
        @endif
        <form method="POST" action="{{ route('admin.quizzes.questions.bulk', $quiz) }}"
            x-data="{
                questions: @js($bulkInitial),
                add() { if (this.questions.length < 50) this.questions.push({ text: '', options: ['', '', '', ''], correct: 0, explanation: '' }) },
                remove(i) { if (this.questions.length > 1) this.questions.splice(i, 1) },
            }">
            @csrf
            <div class="mb-4 max-w-xs"><x-input name="topic" label="Topic (optional — applies to all)" maxlength="120" :value="old('topic')" /></div>
            <div class="space-y-4">
                <template x-for="(q, qi) in questions" :key="qi">
                    <div class="rounded-2xl border border-line bg-slate-50/60 p-4">
                        <div class="mb-2 flex items-center justify-between">
                            <span class="text-sm font-bold text-navy-900">Question <span x-text="qi + 1"></span></span>
                            <button type="button" x-on:click="remove(qi)" x-show="questions.length > 1"
                                class="rounded-lg px-2 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">Remove</button>
                        </div>
                        <textarea :name="'questions[' + qi + '][text]'" x-model="q.text" rows="2" required placeholder="Question text"
                            class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none"></textarea>
                        <div class="mt-3 grid gap-2 sm:grid-cols-2">
                            <template x-for="(opt, oi) in q.options" :key="oi">
                                <label class="flex items-center gap-2 rounded-lg border p-2 transition" :class="q.correct === oi ? 'border-emerald-500 bg-emerald-50' : 'border-slate-200 bg-white'">
                                    <input type="radio" :name="'questions[' + qi + '][correct]'" :value="oi" x-model.number="q.correct"
                                        class="size-4 text-emerald-700 focus:ring-emerald-600" :aria-label="'Option ' + (oi + 1) + ' is correct'">
                                    <input type="text" :name="'questions[' + qi + '][options][' + oi + ']'" x-model="q.options[oi]" maxlength="500"
                                        :placeholder="'Option ' + (oi + 1)" :aria-label="'Option ' + (oi + 1) + ' text'"
                                        class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none">
                                </label>
                            </template>
                        </div>
                        <textarea :name="'questions[' + qi + '][explanation]'" x-model="q.explanation" rows="2"
                            placeholder="Why is this the correct answer? (optional — shown in the result PDF)"
                            class="mt-3 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none"></textarea>
                    </div>
                </template>
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <button type="button" x-on:click="add()"
                    class="inline-flex min-h-11 items-center gap-1 rounded-full border border-dashed border-brand-400 px-4 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                    <x-icon name="plus" class="size-4" /> Add another question
                </button>
                <x-button type="submit">Save <span x-text="questions.length"></span> question<span x-show="questions.length > 1">s</span></x-button>
            </div>
            <p class="mt-3 text-xs text-slate-500">Pick the radio beside the correct option in each question. Use "New question" for multiple-answer, true/false, explanations or custom marks.</p>
        </form>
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
