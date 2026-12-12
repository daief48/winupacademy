{{-- Lightweight CSS bar chart with a screen-reader/text equivalent.
     <x-admin.bars title="Revenue" :items="[['label' => 'Mon', 'value' => 10, 'display' => '৳10']]" />
     layout="rows" (default, horizontal bars) or layout="columns" (vertical columns, for time series). Bars are static (no animation). --}}
@props(['title', 'items', 'color' => 'bg-brand-600', 'empty' => 'No data yet.', 'layout' => 'rows'])
@php
    $items = collect($items)->values();
    $max = max(1, (float) $items->max('value'));
    $total = (float) $items->sum('value');
    $summary = $title.': '.$items->map(fn ($i) => $i['label'].' '.($i['display'] ?? $i['value']))->implode(', ');
    $last = $items->count() - 1;
@endphp
<figure {{ $attributes }}>
    <figcaption class="mb-3 text-sm font-semibold text-navy-900">{{ $title }}</figcaption>
    @if ($items->isEmpty() || ($layout === 'columns' && $total <= 0))
        <p class="rounded-xl border border-dashed border-line bg-canvas px-4 py-8 text-center text-sm text-slate-600">{{ $empty }}</p>
    @elseif ($layout === 'columns')
        <div role="img" aria-label="{{ $summary }}">
            <div class="relative flex h-48 items-end gap-1 border-b border-line sm:gap-1.5" aria-hidden="true">
                <div class="pointer-events-none absolute inset-x-0 top-0 border-t border-dashed border-line"></div>
                <div class="pointer-events-none absolute inset-x-0 top-1/2 border-t border-dashed border-line"></div>
                @foreach ($items as $i => $item)
                    @php $pct = round(max(0, (float) $item['value']) / $max * 100, 1); @endphp
                    <div class="group relative flex h-full flex-1 items-end justify-center" title="{{ $item['label'] }}: {{ $item['display'] ?? $item['value'] }}">
                        <span class="block w-full max-w-8 rounded-t-md {{ $i === $last ? $color : 'bg-brand-300' }} group-hover:bg-brand-700" style="height: {{ $pct > 0 ? max($pct, 2) : 0 }}%"></span>
                        @if ($pct > 0)
                            <span class="pointer-events-none absolute -top-1 left-1/2 z-10 hidden -translate-x-1/2 -translate-y-full rounded-md bg-navy-900 px-2 py-1 text-xs font-semibold whitespace-nowrap text-white shadow-pop group-hover:block">{{ $item['display'] ?? $item['value'] }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="mt-1.5 flex gap-1 text-[11px] text-slate-600 sm:gap-1.5" aria-hidden="true">
                @foreach ($items as $i => $item)
                    <span class="flex-1 truncate text-center {{ $i % 2 === 0 || $i === $last ? '' : 'max-sm:invisible' }}">{{ $item['label'] }}</span>
                @endforeach
            </div>
        </div>
        <p class="mt-2 text-xs text-slate-600">Peak day {{ $items->sortByDesc('value')->first()['display'] ?? '' }}. Latest day highlighted. Hover a column for its value.</p>
        <table class="sr-only">
            <caption>{{ $title }}</caption>
            <thead><tr><th>Item</th><th>Value</th></tr></thead>
            <tbody>@foreach ($items as $item)<tr><td>{{ $item['label'] }}</td><td>{{ $item['display'] ?? $item['value'] }}</td></tr>@endforeach</tbody>
        </table>
    @else
        <ul class="space-y-2" role="img" aria-label="{{ $summary }}">
            @foreach ($items as $item)
                <li class="grid grid-cols-[6rem_1fr_auto] items-center gap-3 text-sm sm:grid-cols-[7rem_1fr_auto]" aria-hidden="true">
                    <span class="truncate text-slate-700" title="{{ $item['label'] }}">{{ $item['label'] }}</span>
                    <span class="h-2.5 overflow-hidden rounded-full bg-slate-100"><span class="block h-full rounded-full {{ $color }}" style="width: {{ round(max(0, (float) $item['value']) / $max * 100, 1) }}%"></span></span>
                    <span class="min-w-14 text-right font-medium text-navy-900 tabular-nums sm:w-20">{{ $item['display'] ?? $item['value'] }}</span>
                </li>
            @endforeach
        </ul>
        <table class="sr-only">
            <caption>{{ $title }}</caption>
            <thead><tr><th>Item</th><th>Value</th></tr></thead>
            <tbody>@foreach ($items as $item)<tr><td>{{ $item['label'] }}</td><td>{{ $item['display'] ?? $item['value'] }}</td></tr>@endforeach</tbody>
        </table>
    @endif
</figure>
