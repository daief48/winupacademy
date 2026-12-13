@extends('layouts.admin')
@section('title', 'SEO')
@section('heading', 'SEO')

@php
    $siteName = \App\Models\Setting::get('site.name', config('app.name'));
    $tagline = (string) \App\Models\Setting::get('site.tagline', '');
    $defTitle = trim($siteName.($tagline ? ' — '.$tagline : ''));
    $defDesc = \Illuminate\Support\Str::limit(strip_tags((string) (\App\Models\Setting::get('seo.description') ?: ($tagline ?: \App\Models\Setting::get('hero.subtitle', '')))), 160);
    $host = parse_url(url('/'), PHP_URL_HOST) ?: url('/');
    $ogImage = $values['seo.og_image'] ?? null;
@endphp

@section('content')
    <form method="POST" action="{{ route('admin.seo.update') }}" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-3">
        @csrf @method('PUT')

        <div class="space-y-6 lg:col-span-2">
            @foreach ($groups as $group)
                <x-card :title="$group['title']">
                    @isset($group['hint'])<p class="mb-4 text-sm text-slate-600">{{ $group['hint'] }}</p>@endisset
                    <div class="grid gap-5 md:grid-cols-2">
                        @foreach ($group['fields'] as $field)
                            @include('admin.settings._field', ['field' => $field, 'value' => $values[$field['key']] ?? null])
                        @endforeach
                    </div>
                </x-card>
            @endforeach
            <x-admin.form-actions><x-button type="submit">Save SEO settings</x-button></x-admin.form-actions>
        </div>

        {{-- Live previews (JS below keeps them in sync as you type) --}}
        <div class="space-y-6 lg:sticky lg:top-20 lg:self-start">
            <x-card title="Google preview">
                <p class="mb-3 text-sm text-slate-600">How a page without its own title appears in search results.</p>
                <div class="rounded-xl border border-line bg-white p-4">
                    <div class="flex items-center gap-2 text-xs text-slate-500">
                        <span class="grid size-5 place-items-center rounded-full bg-brand-50 text-brand-700"><x-icon name="search" class="size-3" /></span>
                        {{ $host }}
                    </div>
                    <p id="seoSerpTitle" class="mt-1 text-lg leading-snug text-[#1a0dab]"></p>
                    <p id="seoSerpDesc" class="text-sm leading-relaxed text-slate-600"></p>
                </div>
                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs font-semibold text-slate-500">
                    <span id="seoTitleCount"></span>
                    <span id="seoDescCount"></span>
                </div>
            </x-card>

            <x-card title="Social share preview">
                <p class="mb-3 text-sm text-slate-600">Facebook, WhatsApp and LinkedIn.</p>
                <div class="overflow-hidden rounded-xl border border-line">
                    <div class="flex h-36 items-center justify-center bg-gradient-to-br from-navy-900 to-brand-600 text-white/60">
                        @if ($ogImage)
                            <img src="{{ asset($ogImage) }}" alt="Current share image" class="h-full w-full object-cover">
                        @else
                            <x-icon name="photo" class="size-10" />
                        @endif
                    </div>
                    <div class="bg-slate-50 px-4 py-3">
                        <p class="text-[11px] tracking-wide text-slate-500 uppercase">{{ strtoupper($host) }}</p>
                        <p id="seoOgTitle" class="mt-0.5 font-bold text-navy-900"></p>
                        <p id="seoOgDesc" class="text-sm text-slate-600"></p>
                    </div>
                </div>
            </x-card>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        (function () {
            var DEF_TITLE = @json($defTitle);
            var DEF_DESC = @json($defDesc);
            var val = function (name) {
                var el = document.querySelector('[name="' + name + '"]');
                return el ? el.value.trim() : '';
            };
            function sync() {
                var title = val('seo__title') || DEF_TITLE;
                var desc = val('seo__description') || DEF_DESC;
                document.getElementById('seoSerpTitle').textContent = title;
                document.getElementById('seoSerpDesc').textContent = desc;
                document.getElementById('seoOgTitle').textContent = val('seo__og_title') || title;
                document.getElementById('seoOgDesc').textContent = val('seo__og_description') || desc;

                var t = val('seo__title').length;
                var d = val('seo__description').length;
                document.getElementById('seoTitleCount').textContent = t ? ('Title: ' + t + ' / 60') : 'Title: using default';
                document.getElementById('seoDescCount').textContent = d ? ('Description: ' + d + ' / 160') : 'Description: using default';
            }
            ['seo__title', 'seo__description', 'seo__og_title', 'seo__og_description'].forEach(function (name) {
                var el = document.querySelector('[name="' + name + '"]');
                if (el) el.addEventListener('input', sync);
            });
            sync();
        })();
    </script>
@endpush
