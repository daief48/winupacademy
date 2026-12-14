@extends('layouts.admin')
@section('title', 'Theme colour')
@section('heading', 'Theme colour')

@php
    // key => { full var->hex map } for the live preview (Ocean included, so switching repaints fully).
    $previewPalettes = collect($themes)->mapWithKeys(fn ($t) => [$t['key'] => $t['vars']])->all();
    $themeLabels = collect($themes)->mapWithKeys(fn ($t) => [$t['key'] => $t['label']])->all();
@endphp

@section('content')
    {{-- Fully self-contained Alpine component (no bundled JS, no rebuild): the palettes are emitted
         with @js so the live preview works purely from this page. --}}
    <div x-data="{
            selected: @js($active),
            palettes: @js($previewPalettes),
            labels: @js($themeLabels),
            labelFor(key) { return this.labels[key] ?? key; },
            paint(el) {
                const vars = this.palettes[this.selected] || {};
                for (const name in vars) el.style.setProperty(name, vars[name]);
            }
        }" class="grid grid-cols-1 gap-6 xl:grid-cols-12">

        {{-- ───────────────── PICKER (form) ───────────────── --}}
        <form method="POST" action="{{ route('admin.theme.update') }}" class="space-y-5 xl:col-span-5">
            @csrf @method('PUT')

            <div class="rounded-2xl border border-line bg-gradient-to-br from-brand-50/70 to-white p-4 shadow-card">
                <p class="flex items-center gap-2 text-sm font-bold text-navy-900">
                    <x-icon name="sparkles" class="size-4 text-brand-600" /> Pick a colour theme
                </p>
                <p class="mt-1 text-sm text-slate-600">
                    Choose a theme to see it in the live preview beside you — the preview updates instantly, right here,
                    with no page reload. Press <strong>Save</strong> to apply it across the whole public site and admin panel.
                </p>
            </div>

            <fieldset class="space-y-4">
                <legend class="sr-only">Site colour theme</legend>
                @foreach ($themes as $theme)
                    <label x-bind:class="selected === '{{ $theme['key'] }}'
                            ? 'border-brand-600 ring-2 ring-brand-600/30 bg-brand-50/40'
                            : 'border-line hover:border-brand-400'"
                        class="flex cursor-pointer items-start gap-4 rounded-2xl border bg-white p-4 shadow-card transition">
                        <input type="radio" name="theme" value="{{ $theme['key'] }}" x-model="selected"
                            class="mt-1 size-4 shrink-0 accent-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2">
                                <span class="text-sm font-bold text-navy-900">{{ $theme['label'] }}</span>
                                @if ($theme['key'] === $active)
                                    <span class="rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-semibold text-brand-700">Current</span>
                                @endif
                            </span>
                            <span class="mt-1 block text-sm text-slate-600">{{ $theme['description'] }}</span>
                            {{-- Swatch row: literal hex so the chips read true regardless of the active theme. --}}
                            <span class="mt-3 flex items-center gap-1.5" aria-hidden="true">
                                @foreach (['dark', 'primary', 'accent', 'canvas'] as $k)
                                    <span class="size-6 rounded-full ring-1 ring-black/10"
                                        style="background: {{ $theme['swatches'][$k] }}"></span>
                                @endforeach
                            </span>
                        </span>
                    </label>
                @endforeach
            </fieldset>

            <x-admin.form-actions>
                <x-button type="submit">Save theme</x-button>
                <span class="text-sm text-slate-500" x-show="selected !== '{{ $active }}'" x-cloak>
                    Unsaved — <span x-text="labelFor(selected)"></span> is previewed but not applied yet.
                </span>
            </x-admin.form-actions>
        </form>

        {{-- ───────────────── LIVE PREVIEW ───────────────── --}}
        <div class="xl:col-span-7">
            <div class="xl:sticky xl:top-20">
                <p class="mb-3 flex items-center gap-2 text-sm font-bold text-navy-900">
                    <x-icon name="eye" class="size-4 text-brand-600" /> Live preview — <span x-text="labelFor(selected)"></span>
                </p>

                {{-- Scoped preview. x-effect paints the selected theme's CSS variables onto THIS element
                     via setProperty; because custom properties cascade, every brand-/navy-* utility inside
                     resolves to the local value — so it recolours instantly on selection, same page, no reload. --}}
                <div x-effect="paint($el)"
                    class="overflow-hidden rounded-2xl border border-line shadow-lift" style="background: var(--color-canvas)">

                    {{-- Mock top bar (dark surface = navy ramp) --}}
                    <div class="flex items-center justify-between gap-3 bg-navy-900 px-4 py-3 text-white">
                        <div class="flex items-center gap-2">
                            <span class="grid size-7 place-items-center rounded-lg bg-white/15 text-xs font-bold">W</span>
                            <span class="text-sm font-bold">Winup Academy</span>
                        </div>
                        <nav class="hidden items-center gap-4 text-sm text-white/80 sm:flex">
                            <span>Courses</span><span>Quizzes</span>
                            <span class="rounded-full px-3 py-1 text-xs font-semibold text-navy-950"
                                style="background: var(--color-accent)">Enroll</span>
                        </nav>
                    </div>

                    <div class="grid grid-cols-1 gap-0 sm:grid-cols-[150px_1fr]">
                        {{-- Mock sidebar (deepest navy) --}}
                        <aside class="bg-navy-950 p-3 text-sm text-white/70">
                            <p class="mb-2 text-[11px] font-semibold tracking-wide text-white/50 uppercase">Menu</p>
                            <ul class="space-y-1">
                                <li class="rounded-lg bg-brand-600 px-3 py-1.5 font-semibold text-white">Dashboard</li>
                                <li class="px-3 py-1.5">Courses</li>
                                <li class="px-3 py-1.5">Orders</li>
                            </ul>
                        </aside>

                        {{-- Mock content --}}
                        <div class="p-5">
                            <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700">
                                New batch
                            </span>
                            <h3 class="mt-3 text-xl font-extrabold text-navy-900">Master your next exam</h3>
                            <p class="mt-1.5 text-sm text-slate-600">
                                Representative UI so you can judge the palette at a glance —
                                <a href="#" class="font-semibold text-brand-600 underline underline-offset-2">a sample link</a>
                                in the brand colour.
                            </p>

                            <div class="mt-4 flex flex-wrap items-center gap-2.5">
                                <span class="inline-flex items-center justify-center rounded-full bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-glow">
                                    Primary button
                                </span>
                                <span class="inline-flex items-center justify-center rounded-full border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-navy-900">
                                    Secondary
                                </span>
                                <span class="inline-flex items-center justify-center rounded-full px-4 py-2 text-sm font-semibold text-navy-950"
                                    style="background: linear-gradient(to bottom, var(--color-gold-400), var(--color-gold-500))">
                                    Gold CTA
                                </span>
                            </div>

                            <div class="mt-4 grid grid-cols-2 gap-3">
                                <div class="rounded-xl border border-line bg-white p-3 shadow-card">
                                    <p class="text-xs font-semibold text-slate-500">Enrolled</p>
                                    <p class="mt-0.5 text-lg font-extrabold text-brand-700">1,284</p>
                                </div>
                                <div class="rounded-xl border border-line bg-white p-3 shadow-card">
                                    <p class="text-xs font-semibold text-slate-500">Pass rate</p>
                                    <p class="mt-0.5 text-lg font-extrabold text-navy-900">92%</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <p class="mt-2 text-xs text-slate-500">
                    This preview mirrors the real brand and surface colours. Saving applies the theme everywhere.
                </p>
            </div>
        </div>
    </div>
@endsection
