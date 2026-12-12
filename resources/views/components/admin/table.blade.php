{{-- Admin data table: <x-admin.table><x-slot:head><th>..</th></x-slot:head> <tr>..</tr></x-admin.table>.
     Sticky header (inside its own scroll area, max-h on tall tables), subtle zebra + hover, horizontal scroll on narrow screens. --}}
@props(['head' => null])
<div class="admin-table-wrap max-h-[75vh] overflow-auto rounded-2xl border border-line bg-white shadow-card" tabindex="0" role="region" aria-label="Data table, scrollable">
    <table {{ $attributes->merge(['class' => 'admin-table min-w-full text-left text-sm']) }}>
        @if ($head)
            <thead class="sticky top-0 z-10 bg-slate-100 text-xs font-bold tracking-wide text-slate-700 uppercase shadow-[0_1px_0_0_#DCE6F5] [&_th]:px-4 [&_th]:py-3 [&_th]:whitespace-nowrap">
                <tr>{{ $head }}</tr>
            </thead>
        @endif
        <tbody class="divide-y divide-slate-100 [&_td]:px-4 [&_td]:py-3 [&_td]:align-top odd:[&_tr]:bg-white even:[&_tr]:bg-slate-50/60 [&_tr:hover]:bg-brand-50/60">{{ $slot }}</tbody>
    </table>
</div>
