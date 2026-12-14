{{-- Order status banner: distinct icon + colour + text per state. <x-payment.status-hero state="paid|review|pending|failed|cancelled|refunded" title="..."> text </x-payment.status-hero> --}}
@props(['state' => 'pending', 'title'])
@php
    $t = [
        'paid' => ['bg-emerald-50 border-emerald-300 text-emerald-900', 'bg-emerald-600 text-white', 'Paid'],
        'review' => ['bg-amber-50 border-amber-300 text-amber-900', 'bg-amber-500 text-navy-950', 'Under review'],
        'pending' => ['bg-orange-50 border-orange-300 text-orange-900', 'bg-orange-600 text-white', 'Awaiting payment'],
        'failed' => ['bg-red-50 border-red-300 text-red-900', 'bg-red-700 text-white', 'Not completed'],
        'cancelled' => ['bg-slate-100 border-slate-300 text-slate-800', 'bg-slate-600 text-white', 'Cancelled'],
        'refunded' => ['bg-violet-50 border-violet-300 text-violet-900', 'bg-violet-700 text-white', 'Refunded'],
    ][$state] ?? null;
    $paths = [
        'paid' => 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'review' => 'M12 6v6l3.75 2.25M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'pending' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z',
        'failed' => 'm9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'cancelled' => 'M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636',
        'refunded' => 'M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3',
    ];
@endphp
<div role="{{ $state === 'failed' ? 'alert' : 'status' }}" data-state="{{ $state }}" class="flex flex-col items-start gap-4 rounded-3xl border-2 p-5 sm:flex-row sm:items-center sm:p-6 {{ $t[0] }}">
    <span class="grid size-14 shrink-0 place-items-center rounded-2xl {{ $t[1] }}" aria-hidden="true">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="size-8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $paths[$state] ?? $paths['pending'] }}" /></svg>
    </span>
    <div class="min-w-0">
        <p class="text-xs font-bold tracking-widest uppercase">{{ $t[2] }}</p>
        <h2 class="text-xl font-extrabold">{{ $title }}</h2>
        <div class="mt-1 text-sm sm:text-base">{{ $slot }}</div>
    </div>
</div>
