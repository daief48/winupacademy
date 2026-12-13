@extends('layouts.admin')
@section('title', 'Sitemap')
@section('heading', 'Sitemap')

@php
    $customActive = $urls->where('is_active', true)->count();
    $lines = substr_count($xml, "\n") + 1;
@endphp

@section('content')
    <div class="space-y-6">
        {{-- Summary --}}
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-line bg-white p-5 shadow-card">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Automatic</p>
                <p class="mt-1 text-3xl font-black text-navy-900">{{ $autoCount }}</p>
                <p class="mt-1 text-xs text-slate-500">Home, courses, quizzes and published pages — kept up to date for you.</p>
            </div>
            <div class="rounded-2xl border border-line bg-white p-5 shadow-card">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Custom</p>
                <p class="mt-1 text-3xl font-black text-navy-900">{{ $customActive }}</p>
                <p class="mt-1 text-xs text-slate-500">Extra URLs you added below that are switched on.</p>
            </div>
            <div class="rounded-2xl border border-brand-200 bg-brand-50/60 p-5 shadow-card">
                <p class="text-xs font-semibold tracking-wide text-brand-700 uppercase">Total in sitemap</p>
                <p class="mt-1 text-3xl font-black text-brand-700">{{ $total }}</p>
                <p class="mt-1 text-xs text-brand-700/80">
                    Live at <a href="{{ route('sitemap') }}" target="_blank" rel="noopener" class="font-semibold underline">{{ route('sitemap') }}</a>
                </p>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="space-y-6">
                {{-- Add a custom URL --}}
                <x-card title="Add a URL">
                    <p class="mb-4 text-sm text-slate-600">Only needed for pages that are not already included automatically. Paste a path such as <code class="rounded bg-slate-100 px-1">/about</code> or a full address.</p>
                    <form method="POST" action="{{ route('admin.sitemap.store') }}" class="grid gap-5">
                        @csrf
                        <x-input name="loc" label="Address" placeholder="/about" hint="A path on this site, or a full https:// URL" required />
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <x-label for="priority">Priority</x-label>
                                <select name="priority" id="priority" class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 shadow-sm transition hover:border-slate-400 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none">
                                    @foreach (['1.0' => '1.0 — highest', '0.8' => '0.8 — high', '0.5' => '0.5 — normal', '0.3' => '0.3 — low'] as $v => $label)
                                        <option value="{{ $v }}" @selected($v === '0.5')>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <p class="text-xs text-slate-500">How important this page is relative to the rest.</p>
                            </div>
                            <div class="space-y-1.5">
                                <x-label for="changefreq">Changes</x-label>
                                <select name="changefreq" id="changefreq" class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 shadow-sm transition hover:border-slate-400 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none">
                                    @foreach (['daily', 'weekly', 'monthly', 'yearly'] as $f)
                                        <option value="{{ $f }}" @selected($f === 'weekly')>{{ ucfirst($f) }}</option>
                                    @endforeach
                                </select>
                                <p class="text-xs text-slate-500">How often the page content changes.</p>
                            </div>
                        </div>
                        <div><x-button type="submit">Add to sitemap</x-button></div>
                    </form>
                </x-card>

                {{-- Custom URLs list --}}
                <x-card title="Custom URLs ({{ $urls->count() }})">
                    @if ($urls->isEmpty())
                        <p class="text-sm text-slate-500">No custom URLs. The automatic entries above already cover your main pages.</p>
                    @else
                        <x-admin.table>
                            <x-slot:head>
                                <th>Address</th>
                                <th>Priority</th>
                                <th>Changes</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </x-slot:head>
                            @foreach ($urls as $u)
                                <tr>
                                    <td class="font-mono break-all text-slate-800">{{ $u->loc }}</td>
                                    <td>{{ $u->priority }}</td>
                                    <td>{{ ucfirst($u->changefreq) }}</td>
                                    <td>
                                        @if ($u->is_active)
                                            <x-badge variant="success">On</x-badge>
                                        @else
                                            <x-badge variant="neutral">Off</x-badge>
                                        @endif
                                    </td>
                                    <td class="text-right whitespace-nowrap">
                                        <form method="POST" action="{{ route('admin.sitemap.toggle', $u) }}" class="inline">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="inline-flex min-h-9 items-center rounded-lg px-2.5 py-1 text-sm font-semibold text-slate-700 hover:bg-slate-100">{{ $u->is_active ? 'Disable' : 'Enable' }}</button>
                                        </form>
                                        <x-admin.delete :action="route('admin.sitemap.destroy', $u)" message="Delete this URL from the sitemap?" />
                                    </td>
                                </tr>
                            @endforeach
                        </x-admin.table>
                    @endif
                </x-card>
            </div>

            {{-- Live XML preview --}}
            <div class="lg:sticky lg:top-20 lg:self-start" x-data="{ copied: false }">
                <x-card title="Live sitemap.xml">
                    <div class="mb-3 flex flex-wrap items-center gap-2">
                        <span class="text-sm text-slate-600">{{ $total }} URLs · {{ $lines }} lines</span>
                        <span class="flex-1"></span>
                        <button type="button" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                            x-on:click="navigator.clipboard.writeText(document.getElementById('sitemapXml').textContent).then(() => { copied = true; setTimeout(() => copied = false, 1500) })">
                            <x-icon name="clipboard" class="size-4" />
                            <span x-text="copied ? 'Copied' : 'Copy'">Copy</span>
                        </button>
                        <a href="{{ route('sitemap') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            <x-icon name="eye" class="size-4" /> View live
                        </a>
                    </div>
                    <pre id="sitemapXml" class="max-h-[70vh] overflow-auto rounded-xl bg-navy-950 p-4 font-mono text-xs leading-relaxed text-slate-100">{{ $xml }}</pre>
                </x-card>
            </div>
        </div>
    </div>
@endsection
