@extends('layouts.admin')
@php
    $isNew = ! $question->exists;
    $oldCorrect = array_map('strval', (array) old('correct', []));
    $opts = old('options') !== null
        ? collect(old('options'))->map(fn ($o, $i) => ['id' => $o['id'] ?? null, 'text' => $o['text'] ?? '', 'correct' => in_array((string) $i, $oldCorrect, true)])->values()->all()
        : $question->options->map(fn ($o) => ['id' => $o->id, 'text' => $o->text, 'correct' => (bool) $o->is_correct])->values()->all();
    while (count($opts) < 4) { $opts[] = ['id' => null, 'text' => '', 'correct' => false]; }
    $typeValue = old('type', $question->type?->value ?? 'single');
    $tf = old('tf_correct', optional($question->options->firstWhere('is_correct', true))->text === 'False' ? 'false' : 'true');
@endphp
@section('title', $isNew ? 'New question' : 'Edit question')
@section('heading', ($isNew ? 'New question' : 'Edit question').' · '.$quiz->title)
@section('actions')<x-button :href="route('admin.quizzes.questions.index', $quiz)" variant="outline" size="sm">Back to questions</x-button>@endsection

@section('content')
    <form method="POST" action="{{ $isNew ? route('admin.quizzes.questions.store', $quiz) : route('admin.questions.update', $question) }}" class="max-w-4xl space-y-6"
        x-data="{ type: @js($typeValue), tf: @js($tf), options: @js($opts),
            add() { if (this.options.length < 8) this.options.push({ id: null, text: '', correct: false }) },
            remove(i) { if (this.options.length > 2) this.options.splice(i, 1) },
            mark(i, on) { if (this.type === 'single') { this.options.forEach((o, n) => o.correct = on && n === i) } else { this.options[i].correct = on } } }">
        @csrf @unless ($isNew) @method('PUT') @endunless
        <x-card title="Question">
            <p class="mb-4 text-sm text-slate-500">Write the question and set how it's scored. Mark the correct answer(s) in the next card below.</p>
            <div class="grid gap-5 md:grid-cols-3">
                <div class="space-y-1.5">
                    <x-label for="type" required>Type</x-label>
                    <select name="type" id="type" x-model="type" class="block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base shadow-sm focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none">
                        <option value="single">Single answer</option>
                        <option value="multiple">Multiple answers</option>
                        <option value="true_false">True / false</option>
                    </select>
                    <p class="text-xs text-slate-500">Single = one right option. Multiple = several right options. True / false = a yes-or-no statement.</p>
                    <x-error for="type" />
                </div>
                <x-input name="marks" label="Marks" type="number" step="0.01" min="0.01" max="100" :value="$question->marks ?? 1" required hint="Points this question is worth. Usually 1." />
                <x-input name="topic" label="Topic" :value="$question->topic" maxlength="120" hint="Optional group label, e.g. “Road signs”. Powers per-topic accuracy in results." />
                <div class="md:col-span-3"><x-textarea name="text" label="Question text" :value="$question->text" rows="3" required hint="The question the student reads. Keep it clear and specific." /></div>
                <div class="md:col-span-3"><x-textarea name="explanation" label="Explanation" :value="$question->explanation" rows="3" hint="Why the answer is correct. Shown in the result review after submitting. Optional but recommended." /></div>
                <x-input name="sort" label="Order" type="number" min="0" :value="$question->sort" hint="Position in the list. Empty = add at the end." />
                <div class="self-end"><x-admin.toggle name="is_active" label="Active (included in quizzes)" :checked="$question->is_active ?? true" hint="Off = saved but not shown to students." /></div>
            </div>
        </x-card>

        <x-card title="Answer options">
            <p class="mb-4 text-sm text-slate-500">Type each option, then tick the correct one(s). Correct options are highlighted green.</p>
            <div x-show="type === 'true_false'" class="space-y-2" role="radiogroup" aria-label="Correct answer">
                <p class="text-sm text-slate-600">Which statement is correct?</p>
                <label class="mr-6 inline-flex items-center gap-2 text-sm"><input type="radio" name="tf_correct" value="true" x-model="tf" class="size-4 text-brand-600"> True</label>
                <label class="inline-flex items-center gap-2 text-sm"><input type="radio" name="tf_correct" value="false" x-model="tf" class="size-4 text-brand-600"> False</label>
            </div>
            <div x-show="type !== 'true_false'" class="space-y-3">
                <p class="text-sm text-slate-600"><span x-show="type === 'single'">Tick the one correct option.</span><span x-show="type === 'multiple'">Tick every correct option (at least two, and at least one wrong option).</span> Empty options are ignored. Up to 8.</p>
                <template x-for="(o, i) in options" :key="i">
                    <div class="flex items-center gap-3 rounded-xl border p-2.5 transition" :class="o.correct ? 'border-emerald-500 bg-emerald-50' : 'border-line bg-white'">
                        <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-slate-100 text-sm font-bold text-navy-900" x-text="String.fromCharCode(65 + i)" aria-hidden="true"></span>
                        <input :type="type === 'multiple' ? 'checkbox' : 'radio'" name="correct[]" :value="i" :checked="o.correct" x-on:change="mark(i, $event.target.checked)" class="size-5 text-emerald-700 focus:ring-emerald-600" :aria-label="'Option ' + (i + 1) + ' is correct'">
                        <input type="hidden" :name="'options[' + i + '][id]'" :value="o.id ?? ''">
                        <input type="text" :name="'options[' + i + '][text]'" x-model="o.text" maxlength="500" :placeholder="'Option ' + (i + 1)" :aria-label="'Option ' + (i + 1) + ' text'" class="block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-base shadow-sm focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none">
                        <button type="button" x-on:click="remove(i)" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-red-700 hover:bg-red-50" :aria-label="'Remove option ' + (i + 1)">Remove</button>
                    </div>
                </template>
                <button type="button" x-on:click="add()" x-show="options.length < 8" class="inline-flex min-h-11 items-center rounded-full border border-dashed border-brand-400 px-4 text-sm font-semibold text-brand-700 hover:bg-brand-50">+ Add option</button>
            </div>
            <x-error for="options" />
        </x-card>

        <x-admin.form-actions>
            <x-button type="submit">{{ $isNew ? 'Save question' : 'Save changes' }}</x-button>
            @if ($isNew)<x-button type="submit" variant="secondary" name="add_another" value="1">Save and add another</x-button>@endif
            <x-button :href="route('admin.quizzes.questions.index', $quiz)" variant="ghost">Cancel</x-button>
        </x-admin.form-actions>
    </form>
@endsection
