@extends('layouts.admin')
@php $isNew = ! $category->exists; @endphp
@section('title', $isNew ? 'New category' : 'Edit category')
@section('heading', $isNew ? 'New PDF category' : 'Edit: '.$category->name)
@section('actions')<x-button :href="route('admin.pdf-categories.index')" variant="outline" size="sm">Back</x-button>@endsection

@section('content')
    <form method="POST" action="{{ $isNew ? route('admin.pdf-categories.store') : route('admin.pdf-categories.update', $category) }}" class="space-y-6">
        @csrf @unless ($isNew) @method('PUT') @endunless
        <x-card title="Details">
            <div class="grid gap-5 md:grid-cols-2">
                <x-input name="name" label="Name" :value="$category->name" required maxlength="160" />
                <x-input name="slug" label="URL slug" :value="$category->slug" hint="Leave empty to generate from the name." />
                <x-input name="sort" label="Order" type="number" min="0" :value="$category->sort ?? 0" />
                <div class="md:col-span-2"><x-textarea name="description" label="Description" :value="$category->description" rows="3" hint="Shown under the category heading." /></div>
            </div>
            <div class="mt-5"><x-admin.toggle name="is_published" label="Published (visible to customers)" :checked="$category->is_published" /></div>
        </x-card>

        <x-admin.form-actions><x-button type="submit">{{ $isNew ? 'Create category' : 'Save changes' }}</x-button><x-button :href="route('admin.pdf-categories.index')" variant="ghost">Cancel</x-button></x-admin.form-actions>
    </form>
@endsection
