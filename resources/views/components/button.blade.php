{{-- <x-button variant="primary|amber|navy|secondary|outline|ghost|light|glass|danger" size="sm|md|lg|xl" :href="..." block>.
     amber = the one warm CTA per viewport (navy label); light/glass = for dark surfaces; shine adds a hover sweep (default on for primary/amber/light). --}}
@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'button', 'block' => false, 'shine' => null])
@php
    $variants = [
        'primary' => 'bg-gradient-to-b from-[#1a6ff0] to-brand-700 text-white shadow-glow ring-1 ring-inset ring-white/20 hover:-translate-y-0.5 hover:from-brand-600 hover:to-brand-800',
        'amber' => 'bg-gradient-to-b from-gold-400 to-gold-500 text-navy-950 shadow-glow-amber ring-1 ring-inset ring-white/40 hover:-translate-y-0.5 hover:brightness-105',
        'navy' => 'bg-gradient-to-b from-navy-800 to-navy-950 text-white shadow-sm ring-1 ring-inset ring-white/10 hover:-translate-y-0.5 hover:from-navy-700',
        'secondary' => 'bg-brand-50 text-brand-700 ring-1 ring-inset ring-brand-100 hover:bg-brand-100',
        'outline' => 'border border-slate-300 bg-white text-navy-900 shadow-sm hover:border-brand-600 hover:text-brand-700',
        'ghost' => 'text-slate-700 hover:bg-slate-900/5 hover:text-navy-900',
        'light' => 'bg-white text-brand-700 shadow-[0_8px_24px_-8px_rgb(0_0_0/.45)] hover:-translate-y-0.5 hover:bg-brand-50',
        'glass' => 'border border-white/35 bg-white/10 text-white backdrop-blur hover:bg-white/20',
        'danger' => 'bg-red-700 text-white shadow-sm hover:bg-red-800',
    ];
    $sizes = ['sm' => 'px-3.5 py-1.5 text-sm', 'md' => 'px-5 py-2.5 text-sm', 'lg' => 'px-7 py-3.5 text-base', 'xl' => 'px-9 py-4 text-base'];
    $shine = $shine ?? in_array($variant, ['primary', 'amber', 'light'], true);
    $classes = 'inline-flex items-center justify-center gap-2 rounded-full font-semibold transition duration-200 active:translate-y-0 active:scale-[0.97] disabled:pointer-events-none disabled:opacity-60 '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']).($block ? ' w-full' : '').($shine ? ' btn-shine' : '');
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
