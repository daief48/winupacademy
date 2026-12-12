@extends('layouts.admin')
@php $isNew = ! $lesson->exists; @endphp
@section('title', $isNew ? 'New lesson' : 'Edit lesson')
@section('heading', ($isNew ? 'New lesson' : 'Edit lesson').' · '.$module->title)
@section('actions')<x-button :href="route('admin.modules.lessons.index', $module)" variant="outline" size="sm">Back</x-button>@endsection

@section('content')
    <form method="POST" action="{{ $isNew ? route('admin.modules.lessons.store', $module) : route('admin.lessons.update', $lesson) }}" class="max-w-3xl space-y-5">
        @csrf @unless ($isNew) @method('PUT') @endunless
        <x-card>
            <div class="grid gap-5 md:grid-cols-2">
                <div class="md:col-span-2"><x-input name="title" label="Title" :value="$lesson->title" required maxlength="190" /></div>
                <div class="md:col-span-2"><x-textarea name="summary" label="Summary" :value="$lesson->summary" rows="2" /></div>
                <div class="md:col-span-2"><x-textarea name="content" label="Content (Markdown)" :value="$lesson->content" rows="14" hint="Markdown only. Raw HTML is stripped when the lesson is shown." /></div>
                <x-input name="video_url" label="Video URL" type="url" :value="$lesson->video_url" hint="https link (YouTube, Vimeo or your host)." />
                <x-input name="duration_minutes" label="Duration (minutes)" type="number" min="0" :value="$lesson->duration_minutes" />
                <x-input name="sort" label="Order" type="number" min="0" :value="$lesson->sort" />
                <div class="self-end"><x-admin.toggle name="is_preview" label="Free preview (visible without premium)" :checked="$lesson->is_preview" /></div>
            </div>
        </x-card>
        <x-admin.form-actions><x-button type="submit">{{ $isNew ? 'Create lesson' : 'Save lesson' }}</x-button></x-admin.form-actions>
    </form>
@endsection
