@extends('layouts.admin')
@php $isNew = ! $course->exists; @endphp
@section('title', $isNew ? 'New course' : 'Edit course')
@section('heading', $isNew ? 'New course' : 'Edit: '.$course->title)
@section('actions')<x-button :href="route('admin.courses.index')" variant="outline" size="sm">Back to courses</x-button>@endsection

@section('content')
    <form method="POST" enctype="multipart/form-data" action="{{ $isNew ? route('admin.courses.store') : route('admin.courses.update', $course) }}" class="space-y-6">
        @csrf @unless ($isNew) @method('PUT') @endunless
        <x-card title="Details">
            <div class="grid gap-5 md:grid-cols-2">
                <x-input name="title" label="Title" :value="$course->title" required maxlength="190" />
                <x-input name="slug" label="URL slug" :value="$course->slug" hint="Leave empty to generate from the title. Lowercase letters, numbers, hyphens." />
                <div class="md:col-span-2"><x-input name="subtitle" label="Subtitle" :value="$course->subtitle" maxlength="255" /></div>
                <x-input name="duration_label" label="Duration" :value="$course->duration_label" maxlength="120" hint="Free text, e.g. “10 days”, “1 month”, “2 months”." />
                <div class="md:col-span-2"><x-textarea name="description" label="Description" :value="$course->description" rows="6" /></div>
                <x-textarea name="outcomes_text" label="What students will learn" :value="implode(PHP_EOL, $course->outcomes ?? [])" rows="6" hint="One outcome per line (up to 20)." />
                <x-textarea name="benefits_text" label="Benefits / what is included" :value="implode(PHP_EOL, $course->benefits ?? [])" rows="6" hint="One benefit per line (up to 20)." />
            </div>
        </x-card>

        <x-card title="Price and discount">
            <div class="grid gap-5 md:grid-cols-3">
                <x-input name="price" label="Price (BDT)" type="number" step="0.01" min="0" :value="$course->price" required />
                <x-input name="discount_price" label="Discount price (BDT)" type="number" step="0.01" min="0" :value="$course->discount_price" hint="Must be lower than the price. Empty = no discount." />
                <x-input name="discount_ends_at" label="Discount ends" type="datetime-local" :value="$course->discount_ends_at?->format('Y-m-d\TH:i')" hint="Empty = no end date." />
            </div>
        </x-card>

        <x-card title="Thumbnail and publishing">
            <div class="grid gap-5 md:grid-cols-2">
                <div class="space-y-2">
                    <x-input name="thumbnail" label="Thumbnail image" type="file" accept="image/png,image/jpeg,image/webp" hint="JPG, PNG or WebP, up to 2 MB." />
                    @if ($course->thumbnail)
                        <div class="flex items-center gap-3"><img src="{{ asset($course->thumbnail) }}" alt="Current thumbnail" class="h-16 w-28 rounded-lg object-cover">
                            <x-admin.toggle name="remove_thumbnail" label="Remove current thumbnail" /></div>
                    @endif
                </div>
                <div class="self-center"><x-admin.toggle name="is_published" label="Published (visible to the public)" :checked="$course->is_published" /></div>
            </div>
        </x-card>

        <x-admin.form-actions><x-button type="submit">{{ $isNew ? 'Create course' : 'Save changes' }}</x-button><x-button :href="route('admin.courses.index')" variant="ghost">Cancel</x-button></x-admin.form-actions>
    </form>
@endsection
