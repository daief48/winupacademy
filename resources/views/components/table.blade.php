{{-- <x-table><x-slot:head><th>..</th></x-slot:head> <tr>..</tr></x-table>. Scrolls horizontally on mobile. --}}
@props(['head' => null])
<div class="overflow-x-auto rounded-2xl border border-slate-200/70 bg-white shadow-card">
    <table {{ $attributes->merge(['class' => 'min-w-full divide-y divide-slate-200 text-left text-sm']) }}>
        @if ($head)
            <thead class="bg-slate-50 text-xs font-semibold tracking-wide text-slate-500 uppercase [&_th]:px-4 [&_th]:py-3">
                <tr>{{ $head }}</tr>
            </thead>
        @endif
        <tbody class="divide-y divide-slate-100 [&_td]:px-4 [&_td]:py-3">{{ $slot }}</tbody>
    </table>
</div>
