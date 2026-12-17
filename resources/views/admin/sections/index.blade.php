@extends('layouts.admin')
@section('title', 'Section visibility')
@section('heading', 'Section visibility')
@section('actions')<x-button :href="route('home')" variant="outline" size="sm" target="_blank">View home page</x-button>@endsection

@section('content')
    <form method="POST" action="{{ route('admin.sections.update') }}" class="max-w-2xl space-y-6">
        @csrf @method('PUT')

        <x-card title="Home page sections">
            <p class="mb-5 text-sm text-slate-500">Turn each section of the public home page on or off. Switch one off to hide it from customers; switch it back on any time. The sections are listed in the order they appear on the page.</p>

            <div class="divide-y divide-line/80">
                @foreach ($sections as $i => $s)
                    <div class="flex items-start justify-between gap-4 py-4">
                        <div class="min-w-0">
                            <p class="flex items-center gap-2 text-sm font-semibold text-navy-900">
                                <span class="grid size-6 shrink-0 place-items-center rounded-md bg-slate-100 text-xs font-bold text-slate-500">{{ $i + 1 }}</span>
                                {{ $s['label'] }}
                            </p>
                            <p class="mt-1 ml-8 text-xs text-slate-500">{{ $s['description'] }}</p>
                        </div>
                        <x-admin.toggle name="section_{{ str_replace('-', '_', $s['key']) }}" label="Show" :checked="$s['visible']" />
                    </div>
                @endforeach
            </div>
        </x-card>

        <x-admin.form-actions><x-button type="submit">Save visibility</x-button></x-admin.form-actions>
    </form>
@endsection
