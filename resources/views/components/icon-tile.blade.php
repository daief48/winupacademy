{{-- Gradient icon tile for bento/feature cards. <x-icon-tile name="check" tone="brand|cyan|amber|navy|soft" size="md|lg" /> --}}
@props(['name', 'tone' => 'brand', 'size' => 'md'])
@php
    $tones = [
        'brand' => 'bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-glow',
        'cyan' => 'bg-gradient-to-br from-cyan-400 to-brand-500 text-white shadow-[0_8px_20px_-6px_rgb(34_211_238/.6)]',
        'amber' => 'bg-gradient-to-br from-gold-400 to-gold-500 text-navy-950 shadow-glow-amber',
        'navy' => 'bg-gradient-to-br from-navy-700 to-navy-950 text-white shadow-sm',
        'soft' => 'bg-brand-50 text-brand-600 ring-1 ring-brand-100',
        'glass' => 'bg-white/10 text-white ring-1 ring-white/20',
    ];
    $sizes = ['md' => 'size-11 rounded-xl [&>svg]:size-5', 'lg' => 'size-14 rounded-2xl [&>svg]:size-7'];
@endphp
<span {{ $attributes->merge(['class' => 'grid shrink-0 place-items-center '.($tones[$tone] ?? $tones['brand']).' '.($sizes[$size] ?? $sizes['md'])]) }}><x-icon :name="$name" /></span>
