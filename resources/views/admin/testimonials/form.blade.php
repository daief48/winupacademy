@extends('layouts.admin')
@php $isNew = ! $testimonial->exists; @endphp
@section('title', $isNew ? 'New testimonial' : 'Edit testimonial')
@section('heading', $isNew ? 'New testimonial' : 'Edit testimonial')
@section('actions')<x-button :href="route('admin.testimonials.index')" variant="outline" size="sm">Back</x-button>@endsection

@section('content')
    <form method="POST" enctype="multipart/form-data" action="{{ $isNew ? route('admin.testimonials.store') : route('admin.testimonials.update', $testimonial) }}" class="max-w-3xl space-y-5">
        @csrf @unless ($isNew) @method('PUT') @endunless
        <x-card>
            <div class="grid gap-5 md:grid-cols-2">
                <x-input name="name" label="Name" :value="$testimonial->name" required maxlength="120" />
                <x-input name="role" label="Role / company" :value="$testimonial->role" maxlength="160" />
                <div class="md:col-span-2"><x-textarea name="quote" label="Quote" :value="$testimonial->quote" rows="4" required /></div>
                <x-input name="rating" label="Rating (1-5)" type="number" min="1" max="5" :value="$testimonial->rating" />
                <x-input name="sort" label="Order" type="number" min="0" :value="$testimonial->sort" />
                <div class="space-y-2 md:col-span-2">
                    <x-input name="avatar" label="Photo" type="file" accept="image/png,image/jpeg,image/webp" hint="JPG, PNG or WebP, up to 2 MB." />
                    @if ($testimonial->avatar)<div class="flex items-center gap-3"><img src="{{ asset($testimonial->avatar) }}" alt="Current photo" class="size-14 rounded-full object-cover"><x-admin.toggle name="remove_avatar" label="Remove current photo" /></div>@endif
                </div>
                <x-admin.toggle name="is_published" label="Published" :checked="$testimonial->is_published" />
                <x-admin.toggle name="is_sample" label="Sample / demo (hidden on the live site)" :checked="$testimonial->is_sample" />
            </div>
        </x-card>
        <x-admin.form-actions><x-button type="submit">{{ $isNew ? 'Create testimonial' : 'Save testimonial' }}</x-button></x-admin.form-actions>
    </form>
@endsection
