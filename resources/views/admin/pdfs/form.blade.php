@extends('layouts.admin')
@php $isNew = ! $pdf->exists; @endphp
@section('title', $isNew ? 'New document' : 'Edit document')
@section('heading', $isNew ? 'New document' : 'Edit: '.$pdf->title)
@section('actions')<x-button :href="route('admin.pdfs.index')" variant="outline" size="sm">Back</x-button>@endsection

@section('content')
    <form method="POST" action="{{ $isNew ? route('admin.pdfs.store') : route('admin.pdfs.update', $pdf) }}" class="space-y-6" enctype="multipart/form-data">
        @csrf @unless ($isNew) @method('PUT') @endunless

        <x-card title="Details">
            <div class="grid gap-5 md:grid-cols-2">
                <x-input name="title" label="Title" :value="$pdf->title" required maxlength="190" />
                <x-input name="slug" label="URL slug" :value="$pdf->slug" hint="Leave empty to generate from the title." />
                <x-select name="category_id" label="Category" :options="$categories" :value="$pdf->category_id" placeholder="— No category —" />
                <x-input name="sort" label="Order" type="number" min="0" :value="$pdf->sort ?? 0" />
                <div class="md:col-span-2"><x-textarea name="description" label="Description" :value="$pdf->description" rows="4" hint="Shown on the document page." /></div>
            </div>
        </x-card>

        <x-card title="Access and price">
            <div class="grid gap-5 md:grid-cols-2">
                <x-select name="access" label="Access" :options="['free' => 'Free (read without login)', 'premium' => 'Premium (paid — buyers only)']" :value="$pdf->access" required />
                <x-input name="price" label="Price (৳)" type="number" step="0.01" min="0" :value="$pdf->price" hint="Required for Premium; ignored for Free." />
            </div>
            <div class="mt-5"><x-admin.toggle name="is_published" label="Published" :checked="$pdf->is_published" /></div>
        </x-card>

        <x-card title="PDF file">
            @unless ($isNew)
                <p class="mb-3 text-sm text-slate-600">
                    Current file: <span class="font-semibold text-navy-900">uploaded</span>
                    @if ($pdf->file_size)<span class="text-slate-500">({{ number_format($pdf->file_size / 1048576, 2) }} MB)</span>@endif
                    — leave the field empty to keep it.
                </p>
            @endunless
            <input type="file" name="file" accept="application/pdf" @if ($isNew) required @endif
                   class="block w-full text-sm text-slate-600 file:mr-4 file:rounded-xl file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
            <p class="mt-2 text-xs text-slate-500">PDF only, up to 30 MB. The file is stored privately and shown read-only — it can never be downloaded by customers.</p>
            <x-error for="file" />
        </x-card>

        <x-admin.form-actions><x-button type="submit">{{ $isNew ? 'Upload document' : 'Save changes' }}</x-button><x-button :href="route('admin.pdfs.index')" variant="ghost">Cancel</x-button></x-admin.form-actions>
    </form>
@endsection
