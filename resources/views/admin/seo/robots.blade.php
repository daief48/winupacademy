@extends('layouts.admin')
@section('title', 'robots.txt')
@section('heading', 'robots.txt')

@section('content')
    <form method="POST" action="{{ route('admin.seo.robots.update') }}" class="grid gap-6 lg:grid-cols-2">
        @csrf @method('PUT')

        <div class="space-y-6">
            <x-card title="robots.txt">
                <p class="mb-4 text-sm text-slate-600">
                    This file tells search engines which pages they may crawl. It is served at
                    <a href="{{ route('robots') }}" target="_blank" rel="noopener" class="font-semibold text-brand-700 hover:underline">{{ route('robots') }}</a>.
                    Leave the box empty to use the safe default shown on the right. A <code class="rounded bg-slate-100 px-1">Sitemap:</code> line is added for you if you do not include one.
                </p>
                <x-textarea name="seo__robots" label="File contents" :value="$robots" rows="14" class="font-mono text-sm"
                    hint="One directive per line, e.g. Disallow: /private" />
            </x-card>

            <x-admin.form-actions>
                <x-button type="submit">Save robots.txt</x-button>
                <x-button variant="outline" :href="route('robots')" target="_blank" rel="noopener">View live file</x-button>
            </x-admin.form-actions>
        </div>

        <div class="lg:sticky lg:top-20 lg:self-start">
            <x-card title="Default (used when the box is empty)">
                <p class="mb-3 text-sm text-slate-600">Allows the public site and blocks the admin, dashboard, checkout and account areas.</p>
                <pre class="overflow-auto rounded-xl bg-navy-950 p-4 font-mono text-xs leading-relaxed text-slate-100">{{ $default }}</pre>
            </x-card>
        </div>
    </form>
@endsection
