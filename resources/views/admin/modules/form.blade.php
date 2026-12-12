@extends('layouts.admin')
@php $isNew = ! $module->exists; @endphp
@section('title', $isNew ? 'New module' : 'Edit module')
@section('heading', ($isNew ? 'New module' : 'Edit module').' · '.$course->title)
@section('actions')<x-button :href="route('admin.courses.modules.index', $course)" variant="outline" size="sm">Back</x-button>@endsection

@section('content')
    <form method="POST" action="{{ $isNew ? route('admin.courses.modules.store', $course) : route('admin.modules.update', $module) }}" class="max-w-2xl space-y-5">
        @csrf @unless ($isNew) @method('PUT') @endunless
        <x-card>
            <div class="space-y-5">
                <x-input name="title" label="Title" :value="$module->title" required maxlength="190" />
                <x-textarea name="description" label="Description" :value="$module->description" rows="3" />
                <x-input name="sort" label="Order" type="number" min="0" :value="$module->sort" hint="Lower numbers appear first." />
            </div>
        </x-card>
        <x-admin.form-actions><x-button type="submit">{{ $isNew ? 'Create module' : 'Save module' }}</x-button></x-admin.form-actions>
    </form>
@endsection
