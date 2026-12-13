@extends('layouts.admin')
@php $isNew = ! $bundle->exists; @endphp
@section('title', $isNew ? 'New package' : 'Edit package')
@section('heading', $isNew ? 'New package' : 'Edit: '.$bundle->title)
@section('actions')<x-button :href="route('admin.bundles.index')" variant="outline" size="sm">Back</x-button>@endsection

@section('content')
    <form method="POST" action="{{ $isNew ? route('admin.bundles.store') : route('admin.bundles.update', $bundle) }}" class="space-y-6">
        @csrf @unless ($isNew) @method('PUT') @endunless

        <x-card title="Details">
            <div class="grid gap-5 md:grid-cols-2">
                <x-input name="title" label="Title" :value="$bundle->title" required maxlength="190" />
                <x-input name="slug" label="URL slug" :value="$bundle->slug" hint="Leave empty to generate from the title." />
                <x-input name="price" label="Price (৳)" type="number" step="0.01" min="0" :value="$bundle->price" required />
                <x-input name="sort" label="Order" type="number" min="0" :value="$bundle->sort ?? 0" />
                <div class="md:col-span-2"><x-textarea name="description" label="Description" :value="$bundle->description" rows="3" /></div>
            </div>
            <div class="mt-5"><x-admin.toggle name="is_published" label="Published" :checked="$bundle->is_published" /></div>
        </x-card>

        <x-card title="Quizzes in this package">
            <p class="text-sm text-slate-600">Pick the premium quizzes a buyer unlocks with this package.</p>
            <x-error for="quizzes" />
            @if ($quizzes->isEmpty())
                <p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-800">No premium quizzes exist yet. Create some premium quizzes first.</p>
            @else
                <div class="mt-4 grid gap-2 sm:grid-cols-2">
                    @foreach ($quizzes as $quiz)
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 hover:border-brand-400 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50/60">
                            <input type="checkbox" name="quizzes[]" value="{{ $quiz->id }}" @checked(in_array($quiz->id, old('quizzes', $selected), true)) class="rounded text-brand-600 focus:ring-brand-600">
                            <span class="text-sm font-medium text-navy-900">{{ $quiz->title }}</span>
                        </label>
                    @endforeach
                </div>
            @endif
        </x-card>

        <x-admin.form-actions><x-button type="submit">{{ $isNew ? 'Create package' : 'Save changes' }}</x-button><x-button :href="route('admin.bundles.index')" variant="ghost">Cancel</x-button></x-admin.form-actions>
    </form>
@endsection
