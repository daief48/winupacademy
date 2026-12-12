@extends('layouts.admin')
@php $isNew = ! $faq->exists; @endphp
@section('title', $isNew ? 'New FAQ' : 'Edit FAQ')
@section('heading', $isNew ? 'New FAQ' : 'Edit FAQ')
@section('actions')<x-button :href="route('admin.faqs.index')" variant="outline" size="sm">Back</x-button>@endsection

@section('content')
    <form method="POST" action="{{ $isNew ? route('admin.faqs.store') : route('admin.faqs.update', $faq) }}" class="max-w-3xl space-y-5">
        @csrf @unless ($isNew) @method('PUT') @endunless
        <x-card>
            <div class="space-y-5">
                <x-input name="question" label="Question" :value="$faq->question" required maxlength="255" />
                <x-textarea name="answer" label="Answer" :value="$faq->answer" rows="6" required />
                <x-input name="sort" label="Order" type="number" min="0" :value="$faq->sort" />
                <x-admin.toggle name="is_published" label="Published" :checked="$faq->is_published" />
            </div>
        </x-card>
        <x-admin.form-actions><x-button type="submit">{{ $isNew ? 'Create FAQ' : 'Save FAQ' }}</x-button></x-admin.form-actions>
    </form>
@endsection
