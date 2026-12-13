@extends('layouts.admin')
@section('title', '301 Redirects')
@section('heading', '301 Redirects')

@section('content')
    <div class="space-y-6">
        <x-card title="Add a redirect">
            <p class="mb-4 text-sm text-slate-600">
                Send visitors from an old or changed address to a new one — useful after renaming a page so old links and search results still work.
                This applies to public pages only; <code class="rounded bg-slate-100 px-1">/admin…</code> and <code class="rounded bg-slate-100 px-1">/api…</code> are never redirected.
            </p>
            <form method="POST" action="{{ route('admin.redirects.store') }}" class="grid gap-5 md:grid-cols-12 md:items-start">
                @csrf
                <div class="md:col-span-5">
                    <x-input name="from_path" label="From (old path)" placeholder="/old-course" hint="A path on this site, e.g. /old-course" required />
                </div>
                <div class="md:col-span-5">
                    <x-input name="to_url" label="To (new path or full URL)" placeholder="/courses" hint="A path like /courses, or a full https:// address" required />
                </div>
                <div class="md:col-span-2 space-y-1.5">
                    <x-label for="status_code">Type</x-label>
                    <select name="status_code" id="status_code" class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 shadow-sm transition hover:border-slate-400 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none">
                        <option value="301">301 — permanent</option>
                        <option value="302">302 — temporary</option>
                    </select>
                    <p class="text-xs text-slate-500">Use 301 for a permanent move.</p>
                </div>
                <div class="md:col-span-12">
                    <x-button type="submit">Add redirect</x-button>
                </div>
            </form>
        </x-card>

        <x-card title="Redirects ({{ $redirects->count() }})">
            @if ($redirects->isEmpty())
                <x-empty-state icon="arrow-right" title="No redirects yet" description="Add one above to forward an old address to a new page." />
            @else
                <x-admin.table>
                    <x-slot:head>
                        <th>From</th>
                        <th>To</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </x-slot:head>
                    @foreach ($redirects as $r)
                        <tr>
                            <td class="font-mono text-slate-800">{{ $r->from_path }}</td>
                            <td class="font-mono break-all text-slate-600">{{ $r->to_url }}</td>
                            <td>{{ $r->status_code }}</td>
                            <td>
                                @if ($r->is_active)
                                    <x-badge variant="success">Active</x-badge>
                                @else
                                    <x-badge variant="neutral">Off</x-badge>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <form method="POST" action="{{ route('admin.redirects.toggle', $r) }}" class="inline">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="inline-flex min-h-9 items-center rounded-lg px-2.5 py-1 text-sm font-semibold text-slate-700 hover:bg-slate-100">{{ $r->is_active ? 'Disable' : 'Enable' }}</button>
                                </form>
                                <x-admin.delete :action="route('admin.redirects.destroy', $r)" message="Delete this redirect? This cannot be undone." />
                            </td>
                        </tr>
                    @endforeach
                </x-admin.table>
            @endif
        </x-card>
    </div>
@endsection
