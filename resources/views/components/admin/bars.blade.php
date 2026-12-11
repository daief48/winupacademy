{{-- Lightweight CSS bar chart with a screen-reader/text equivalent.
     <x-admin.bars title="Revenue" :items="[['label' => 'Mon', 'value' => 10, 'display' => '৳10']]" /> --}}
@props(['title', 'items', 'color' => 'bg-brand-600', 'empty' => 'No data yet.'])
@php
    $items = collect($items)->values();
    $max = max(1, (float) $items->max('value'));
    $summary = $title.': '.$items->map(fn ($i) => $i['label'].' '.($i['display'] ?? $i['value']))->implode(', ');
@endphp
<figure {{ $attributes }}>
    <figcaption class="mb-3 text-sm font-semibold text-navy-900">{{ $title }}</figcaption>
    @if ($items->isEmpty())
        <p class="text-sm text-slate-500">{{ $empty }}</p>
    @else
        <ul class="space-y-2" role="img" aria-label="{{ $summary }}">
            @foreach ($items as $item)
                <li class="grid grid-cols-[7rem_1fr_auto] items-center gap-3 text-sm" aria-hidden="true">
                    <span class="truncate text-slate-600" title="{{ $item['label'] }}">{{ $item['label'] }}</span>
                    <span class="h-3 overflow-hidden rounded-full bg-slate-100"><span class="block h-full rounded-full {{ $color }}" style="width: {{ round(max(0, (float) $item['value']) / $max * 100, 1) }}%"></span></span>
                    <span class="w-20 text-right font-medium text-navy-900 tabular-nums">{{ $item['display'] ?? $item['value'] }}</span>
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
