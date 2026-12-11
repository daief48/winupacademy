{{-- Horizontal bars with the numbers printed as text, so the chart never relies on colour or sight alone.
     rows: [['label'=>..,'percent'=>..,'correct'=>..,'answered'=>..], ...] --}}
@props(['rows', 'caption'])
<figure>
    <figcaption class="sr-only">{{ $caption }}</figcaption>
    <ul class="space-y-3">
        @foreach ($rows as $row)
            @php $tone = $row['percent'] >= 70 ? 'bg-emerald-600' : ($row['percent'] >= 50 ? 'bg-amber-500' : 'bg-red-600'); @endphp
            <li>
                <div class="flex items-baseline justify-between gap-3 text-sm">
                    <span class="min-w-0 truncate font-medium text-navy-900">{{ $row['label'] }}</span>
                    <span class="shrink-0 text-slate-600">{{ $row['percent'] }}% <span class="text-xs">({{ $row['correct'] }}/{{ $row['answered'] }} correct)</span></span>
                </div>
                <div class="mt-1 h-2.5 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                    <div class="h-full rounded-full {{ $tone }}" style="width: {{ $row['percent'] }}%"></div>
                </div>
            </li>
        @endforeach
    </ul>
</figure>
