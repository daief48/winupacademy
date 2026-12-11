{{-- <x-card title="..." variant="default|glass|gradient|dark|flat" hover padding>. Slots: header, footer. --}}
@props(['padding' => true, 'title' => null, 'variant' => 'default', 'hover' => false])
@php
    $surface = [
        'default' => 'border border-line bg-white shadow-card',
        'flat' => 'border border-line bg-white',
        'glass' => 'glass',
        'gradient' => 'gradient-border shadow-lift',
        'dark' => 'on-dark border border-white/10 bg-gradient-to-br from-navy-800 to-navy-950 text-navy-100 shadow-pop',
    ][$variant] ?? 'border border-line bg-white shadow-card';
@endphp
<div {{ $attributes->merge(['class' => 'rounded-2xl '.$surface.($hover ? ' lift' : '')]) }}>
    @if ($title || isset($header))
        <div class="flex items-center justify-between gap-3 border-b border-line/80 px-5 py-4 sm:px-6">
            <h2 class="text-base font-bold text-navy-900">{{ $title }}</h2>
            {{ $header ?? '' }}
        </div>
    @endif
    <div @class(['p-5 sm:p-6' => $padding])>{{ $slot }}</div>
    @isset($footer)
        <div class="rounded-b-2xl border-t border-line/80 bg-slate-50/80 px-5 py-3 sm:px-6">{{ $footer }}</div>
    @endisset
</div>
