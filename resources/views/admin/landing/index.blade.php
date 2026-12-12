@extends('layouts.admin')
@section('title', 'Landing content')
@section('heading', 'Landing content studio')

@php
    // Inline collection panels live alongside the schema groups in the switcher.
    $collectionMeta = [
        'testimonials' => ['title' => 'Testimonials', 'icon' => 'chat', 'section' => 'testimonials'],
        'faqs' => ['title' => 'FAQs', 'icon' => 'question', 'section' => 'faq'],
    ];
    $validKeys = array_merge(array_keys($groups), array_keys($collectionMeta));

    // The panel to open on load (a validation error flashes old('panel'); otherwise the controller's $active).
    $activeKey = old('panel', $active);
    $activeKey = in_array($activeKey, $validKeys, true) ? $activeKey : array_key_first($groups);

    // Section anchor the preview should scroll to for the active panel.
    $activeSection = $groups[$activeKey]['section'] ?? ($collectionMeta[$activeKey]['section'] ?? '');

    $previewUrl = route('home').'?preview=1';
@endphp

@section('content')
    <div x-data="landingStudio('{{ $activeKey }}')" class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        {{-- ───────────────── EDITOR ───────────────── --}}
        <div class="space-y-5 xl:col-span-5">
            {{-- Intro / help --}}
            <div class="rounded-2xl border border-line bg-gradient-to-br from-brand-50/70 to-white p-4 shadow-card">
                <p class="flex items-center gap-2 text-sm font-bold text-navy-900">
                    <x-icon name="sparkles" class="size-4 text-brand-600" /> Shape your landing page
                </p>
                <p class="mt-1 text-sm text-slate-600">
                    Pick a section below, edit its content, and watch the live preview update beside you. Text edits appear as you type; images and other fields show after you save.
                </p>
            </div>

            {{-- Section switcher --}}
            <div role="tablist" aria-label="Landing sections" class="flex flex-wrap gap-2">
                @foreach ($groups as $key => $group)
                    <button type="button" role="tab" x-bind:aria-selected="active === '{{ $key }}' ? 'true' : 'false'"
                        x-on:click="setActive('{{ $key }}', '{{ $group['section'] ?? '' }}')"
                        x-bind:class="active === '{{ $key }}' ? 'border-brand-600 bg-brand-600 text-white shadow-glow' : 'border-line bg-white text-slate-700 hover:border-brand-400 hover:text-brand-700'"
                        class="inline-flex items-center gap-2 rounded-full border px-3.5 py-2 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                        <x-icon :name="$group['icon'] ?? 'star'" class="size-4" /> {{ $group['title'] }}
                    </button>
                @endforeach

                {{-- Collections are first-class panels now --}}
                <span class="mx-1 hidden h-6 w-px self-center bg-line sm:block" aria-hidden="true"></span>
                @foreach ($collectionMeta as $key => $meta)
                    <button type="button" role="tab" x-bind:aria-selected="active === '{{ $key }}' ? 'true' : 'false'"
                        x-on:click="setActive('{{ $key }}', '{{ $meta['section'] }}')"
                        x-bind:class="active === '{{ $key }}' ? 'border-brand-600 bg-brand-600 text-white shadow-glow' : 'border-line bg-white text-slate-700 hover:border-brand-400 hover:text-brand-700'"
                        class="inline-flex items-center gap-2 rounded-full border px-3.5 py-2 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                        <x-icon :name="$meta['icon']" class="size-4" /> {{ $meta['title'] }}
                    </button>
                @endforeach
            </div>

            {{-- One form per schema panel --}}
            @foreach ($groups as $key => $group)
                <form method="POST" action="{{ route('admin.landing.update') }}" enctype="multipart/form-data"
                    x-show="active === '{{ $key }}'" x-cloak class="space-y-5">
                    @csrf @method('PUT')
                    <input type="hidden" name="panel" value="{{ $key }}">
                    <x-card :title="$group['title']">
                        @isset($group['hint'])<p class="mb-4 text-sm text-slate-600">{{ $group['hint'] }}</p>@endisset
                        <div class="grid gap-5 md:grid-cols-2" x-on:input="live($event)">
                            @foreach ($group['fields'] as $field)
                                @include('admin.settings._field', ['field' => $field, 'value' => $values[$field['key']] ?? null])
                            @endforeach
                        </div>
                        <x-admin.form-actions>
                            @if ($group['section'] ?? false)
                                <button type="button" x-on:click="scrollPreview('{{ $group['section'] }}')" class="text-sm font-semibold text-slate-500 transition hover:text-brand-700">Jump to in preview</button>
                            @endif
                            <x-button type="submit">Save</x-button>
                        </x-admin.form-actions>
                    </x-card>
                </form>
            @endforeach

            {{-- Inline collection panels --}}
            @include('admin.landing._testimonials', ['testimonials' => $testimonials])
            @include('admin.landing._faqs', ['faqs' => $faqs])
        </div>

        {{-- ───────────────── LIVE PREVIEW ───────────────── --}}
        <div class="xl:col-span-7">
            <div class="xl:sticky xl:top-20">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <p class="flex items-center gap-2 text-sm font-bold text-navy-900"><x-icon name="eye" class="size-4 text-brand-600" /> Live preview</p>
                    <div class="flex items-center gap-2">
                        {{-- Device segmented toggle --}}
                        <div class="inline-flex rounded-full border border-line bg-slate-100 p-0.5" role="group" aria-label="Preview device">
                            <button type="button" x-on:click="setDevice('desktop')" x-bind:aria-pressed="device === 'desktop' ? 'true' : 'false'"
                                x-bind:class="device === 'desktop' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                                class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                                <x-icon name="desktop" class="size-3.5" /> Desktop
                            </button>
                            <button type="button" x-on:click="setDevice('mobile')" x-bind:aria-pressed="device === 'mobile' ? 'true' : 'false'"
                                x-bind:class="device === 'mobile' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                                class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                                <x-icon name="mobile" class="size-3.5" /> Mobile
                            </button>
                        </div>
                        <button type="button" x-on:click="reloadPreview()" class="inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-brand-400 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                            <x-icon name="clock" class="size-3.5" /> Refresh
                        </button>
                        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-brand-400 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                            Open <x-icon name="arrow-right" class="size-3.5" />
                        </a>
                    </div>
                </div>

                {{-- Device frame: desktop = full width, mobile = centered phone-sized frame --}}
                <div class="mx-auto w-full transition-[max-width] duration-500 ease-out"
                    x-bind:class="device === 'mobile' ? 'max-w-[390px]' : 'max-w-full'">
                    <div class="overflow-hidden border border-line bg-white shadow-lift transition-all duration-500 ease-out"
                        x-bind:class="device === 'mobile' ? 'rounded-[2.25rem] ring-4 ring-navy-900/5' : 'rounded-2xl'">
                        <div class="flex items-center gap-1.5 border-b border-line bg-slate-50 px-4 py-2.5">
                            <span class="size-2.5 rounded-full bg-red-400"></span>
                            <span class="size-2.5 rounded-full bg-amber-400"></span>
                            <span class="size-2.5 rounded-full bg-green-400"></span>
                            <span class="ml-3 truncate text-xs text-slate-400">{{ parse_url(route('home'), PHP_URL_HOST) }}</span>
                        </div>
                        <iframe x-ref="preview" src="{{ $previewUrl }}" x-on:load="scrollPreview('{{ $activeSection }}')"
                            class="h-[74vh] w-full bg-white" title="Landing page live preview"></iframe>
                    </div>
                </div>
                <p class="mt-2 text-center text-xs text-slate-500">This is the real home page. Collections (testimonials, FAQs) and saved changes refresh here automatically.</p>
            </div>
        </div>
    </div>
@endsection
