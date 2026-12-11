{{-- <x-table><x-slot:head><th>..</th></x-slot:head> <tr>..</tr></x-table>. Scrolls horizontally on mobile. --}}
@props(['head' => null])
<div class="overflow-x-auto rounded-2xl border border-line bg-white shadow-card">
    <table {{ $attributes->merge(['class' => 'min-w-full divide-y divide-line text-left text-sm']) }}>
        @if ($head)
            <thead class="bg-slate-50/90 text-xs font-bold tracking-wide text-slate-600 uppercase [&_th]:px-4 [&_th]:py-3">
                <tr>{{ $head }}</tr>
            </thead>
        @endif
        <tbody class="divide-y divide-slate-100 [&_td]:px-4 [&_td]:py-3 [&_tr:hover]:bg-brand-50/40">{{ $slot }}</tbody>
    </table>
</div>
