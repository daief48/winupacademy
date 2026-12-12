{{-- Flat admin stat tile (calm, no gradient): <x-admin.stat label value hint icon href :tone="'default|warn'" /> --}}
@props(['label', 'value', 'hint' => null, 'icon' => null, 'href' => null, 'tone' => 'default'])
@php
    $tag = $href ? 'a' : 'div';
    $iconCls = $tone === 'warn' ? 'bg-amber-50 text-amber-900 ring-amber-200' : 'bg-brand-50 text-brand-700 ring-brand-100';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'group flex items-start gap-3 rounded-xl border border-line bg-white p-4 transition'.($href ? ' hover:border-brand-400 hover:shadow-card focus-visible:outline-2 focus-visible:outline-brand-600' : '')]) }}>
    @if ($icon)
        <span class="grid size-10 shrink-0 place-items-center rounded-lg ring-1 ring-inset {{ $iconCls }}"><x-icon :name="$icon" class="size-5" /></span>
    @endif
    <div class="min-w-0 flex-1">
        <p class="text-sm font-medium text-slate-700">{{ $label }}</p>
        <p class="truncate text-2xl font-extrabold tracking-tight text-navy-900 tabular-nums">{{ $value }}</p>
        @if ($hint)<p class="text-xs text-slate-600">{{ $hint }}</p>@endif
    </div>
    @if ($href)<x-icon name="arrow-right" class="mt-1 size-4 shrink-0 text-slate-500 transition group-hover:translate-x-0.5 group-hover:text-brand-700" />@endif
</{{ $tag }}>
