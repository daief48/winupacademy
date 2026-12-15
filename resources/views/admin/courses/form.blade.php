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
                <x-select name="batch_mode" label="Batch type" :options="['online' => 'Online batch', 'offline' => 'Offline batch']" :value="$course->batch_mode" placeholder="Not set" hint="Shown to students as a small tag." />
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

        <x-card title="Thumbnail, PDFs and publishing">
            <div class="space-y-2">
                <x-input name="thumbnail" label="Thumbnail image" type="file" accept="image/png,image/jpeg,image/webp" hint="JPG, PNG or WebP, up to 2 MB. The cover shown on cards and the course page." />
                @if ($course->thumbnail)
                    <div class="flex items-center gap-3"><img src="{{ asset($course->thumbnail) }}" alt="Current thumbnail" class="h-16 w-28 rounded-lg object-cover">
                        <x-admin.toggle name="remove_thumbnail" label="Remove current thumbnail" /></div>
                @endif
            </div>

            <div class="mt-6 border-t border-line/80 pt-5">
                <p class="text-sm font-semibold text-navy-900">Course PDFs (syllabus, notes, materials)</p>
                <p class="mt-1 text-xs text-slate-500">Add one or more PDFs — each appears as a download on the course page. Use the <span class="font-semibold">+ Add PDF</span> button for extra files. PDF only, up to 10&nbsp;MB each (up to 12).</p>

                @if ($course->documents->isNotEmpty())
                    <div class="mt-4 space-y-2">
                        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Current PDFs</p>
                        @foreach ($course->documents as $doc)
                            <div class="flex flex-wrap items-center gap-3 rounded-xl border border-line bg-slate-50/60 px-3.5 py-2.5">
                                <a href="{{ asset($doc->path) }}" target="_blank" rel="noopener" class="inline-flex min-w-0 flex-1 items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline">
                                    <x-icon name="download" class="size-4 shrink-0" /><span class="truncate">{{ $doc->label() }}</span>
                                    @if ($doc->size)<span class="shrink-0 text-xs font-normal text-slate-500">({{ number_format($doc->size / 1048576, 2) }} MB)</span>@endif
                                </a>
                                <label class="inline-flex items-center gap-2 text-sm text-red-700">
                                    <input type="checkbox" name="remove_documents[]" value="{{ $doc->id }}" class="size-4 rounded border-slate-300 text-red-600 focus:ring-red-500"> Remove
                                </label>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="mt-4 space-y-3" x-data="{ rows: [{ id: 1 }], next: 2, add() { if (this.rows.length < 12) this.rows.push({ id: this.next++ }) }, remove(i) { this.rows.splice(i, 1) } }">
                    <template x-for="(row, i) in rows" :key="row.id">
                        <div class="flex flex-wrap items-center gap-3 rounded-xl border border-dashed border-slate-300 p-2.5">
                            <input type="file" :name="'documents[' + i + ']'" accept="application/pdf"
                                   class="block min-w-0 flex-1 text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
                            <input type="text" :name="'document_titles[' + i + ']'" maxlength="190" placeholder="Title (optional)"
                                   class="block w-48 min-h-10 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none">
                            <button type="button" x-on:click="remove(i)" x-show="rows.length > 1" class="inline-flex min-h-10 items-center rounded-lg px-3 text-sm font-medium text-red-700 hover:bg-red-50">Remove</button>
                        </div>
                    </template>
                    <button type="button" x-on:click="add()" x-show="rows.length < 12" class="inline-flex min-h-10 items-center rounded-full border border-dashed border-brand-400 px-4 text-sm font-semibold text-brand-700 hover:bg-brand-50">+ Add PDF</button>
                </div>
                <x-error for="documents" />
            </div>

            <div class="mt-6 border-t border-line/80 pt-5"><x-admin.toggle name="is_published" label="Published (visible to the public)" :checked="$course->is_published" /></div>
        </x-card>

        <x-admin.form-actions><x-button type="submit">{{ $isNew ? 'Create course' : 'Save changes' }}</x-button><x-button :href="route('admin.courses.index')" variant="ghost">Cancel</x-button></x-admin.form-actions>
    </form>
@endsection
