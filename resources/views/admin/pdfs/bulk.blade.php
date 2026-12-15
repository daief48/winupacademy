@extends('layouts.admin')
@section('title', 'Bulk upload PDFs')
@section('heading', 'Bulk upload PDFs')
@section('actions')<x-button :href="route('admin.pdfs.index')" variant="outline" size="sm">Back</x-button>@endsection

@section('content')
    <form method="POST" action="{{ route('admin.pdfs.bulk.store') }}" class="space-y-6" enctype="multipart/form-data"
          x-data="{ access: @js(old('access', 'free')) }">
        @csrf

        <x-card title="Where these PDFs go">
            <p class="mb-4 text-sm text-slate-500">Pick one category and access level — they apply to every file you upload below. You can edit any document individually afterwards.</p>
            <div class="grid gap-5 md:grid-cols-2">
                <x-select name="category_id" label="Category" :options="$categories" :value="old('category_id')" placeholder="— No category —" hint="All uploaded PDFs are added to this category." />
                <x-select name="access" label="Access" x-model="access" :options="['free' => 'Free (read without login)', 'premium' => 'Premium (paid — buyers only)']" :value="old('access', 'free')" required hint="Free = anyone can read. Premium = only buyers." />
                <div x-show="access === 'premium'" x-cloak>
                    <x-input name="price" label="Price (৳)" type="number" step="0.01" min="0" :value="old('price')" hint="Same price for every PDF in this batch. Required for Premium." />
                </div>
            </div>
            <div class="mt-5"><x-admin.toggle name="is_published" label="Publish immediately" :checked="(bool) old('is_published')" /></div>
        </x-card>

        <x-card title="PDF files">
            <p class="mb-4 text-sm text-slate-500">Click <span class="font-semibold">+ Add PDF</span> to add another file. Leave the title empty to use the file name. PDF only, up to 30&nbsp;MB each (up to 20 files).</p>
            <div class="space-y-3" x-data="{ rows: [{ id: 1 }], next: 2, add() { if (this.rows.length < 20) this.rows.push({ id: this.next++ }) }, remove(i) { this.rows.splice(i, 1) } }">
                <template x-for="(row, i) in rows" :key="row.id">
                    <div class="flex flex-wrap items-center gap-3 rounded-xl border border-dashed border-slate-300 p-2.5">
                        <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-slate-100 text-sm font-bold text-navy-900" x-text="i + 1" aria-hidden="true"></span>
                        <input type="file" :name="'files[' + i + ']'" accept="application/pdf"
                               class="block min-w-0 flex-1 text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
                        <input type="text" :name="'titles[' + i + ']'" maxlength="190" placeholder="Title (optional)"
                               class="block w-48 min-h-10 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none">
                        <button type="button" x-on:click="remove(i)" x-show="rows.length > 1" class="inline-flex min-h-10 items-center rounded-lg px-3 text-sm font-medium text-red-700 hover:bg-red-50">Remove</button>
                    </div>
                </template>
                <button type="button" x-on:click="add()" x-show="rows.length < 20" class="inline-flex min-h-10 items-center rounded-full border border-dashed border-brand-400 px-4 text-sm font-semibold text-brand-700 hover:bg-brand-50">+ Add PDF</button>
            </div>
            <x-error for="files" />
        </x-card>

        <x-admin.form-actions><x-button type="submit">Upload PDFs</x-button><x-button :href="route('admin.pdfs.index')" variant="ghost">Cancel</x-button></x-admin.form-actions>
    </form>
@endsection
