{{-- Horizontal bars with the numbers printed as text, so the chart never relies on colour or sight alone.
     rows: [['label'=>..,'percent'=>..,'correct'=>..,'answered'=>..], ...] --}}
@props(['rows', 'caption'])
<figure>
    <figcaption class="sr-only">{{ $caption }}</figcaption>
    <ul class="space-y-4" role="list">
        @foreach ($rows as $row)
            @php
                $strong = $row['percent'] >= 70; $mid = $row['percent'] >= 50;
                $tone = $strong ? 'bg-emerald-600' : ($mid ? 'bg-amber-500' : 'bg-red-600');
                $text = $strong ? 'Strong' : ($mid ? 'Improving' : 'Needs work');
                $chip = $strong ? 'bg-emerald-50 text-emerald-800 ring-emerald-200' : ($mid ? 'bg-amber-50 text-amber-900 ring-amber-300' : 'bg-red-50 text-red-800 ring-red-200');
            @endphp
            <li>
                <div class="flex items-center justify-between gap-3 text-sm">
                    <span class="min-w-0 truncate font-semibold text-navy-900">{{ $row['label'] }}</span>
                    <span class="flex shrink-0 items-center gap-2"><span class="rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $chip }}">{{ $text }}</span><span class="font-bold text-navy-900 tabular-nums">{{ $row['percent'] }}%</span></span>
                </div>
                <div class="mt-1.5 h-3 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                    <div class="st-bar h-full w-full rounded-full {{ $tone }}" style="--v: {{ max(0.02, min(100, $row['percent']) / 100) }}"></div>
                </div>
                <p class="mt-1 text-xs text-slate-600">{{ $row['correct'] }}/{{ $row['answered'] }} correct</p>
            </li>
        @endforeach
    </ul>
</figure>
