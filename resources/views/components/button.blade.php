@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'button', 'block' => false])
@php
    $variants = [
        'primary' => 'bg-brand-600 text-white shadow-sm hover:bg-brand-700',
        'navy' => 'bg-navy-900 text-white shadow-sm hover:bg-navy-800',
        'secondary' => 'bg-brand-50 text-brand-700 hover:bg-brand-100',
        'outline' => 'border border-slate-300 bg-white text-navy-900 hover:border-brand-600 hover:text-brand-700',
        'ghost' => 'text-slate-700 hover:bg-slate-100',
        'light' => 'bg-white text-brand-700 shadow-sm hover:bg-brand-50',
        'danger' => 'bg-red-600 text-white shadow-sm hover:bg-red-700',
    ];
    $sizes = ['sm' => 'px-3 py-1.5 text-sm', 'md' => 'px-5 py-2.5 text-sm', 'lg' => 'px-7 py-3.5 text-base'];
    $classes = 'inline-flex items-center justify-center gap-2 rounded-lg font-semibold transition disabled:pointer-events-none disabled:opacity-60 '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']).($block ? ' w-full' : '');
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
