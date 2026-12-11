{{-- <x-badge type="free" /> <x-badge type="premium" /> <x-badge type="locked" />
     or <x-badge variant="success">Paid</x-badge>. Variants: neutral primary success warning danger info free premium locked offer dark. --}}
@props(['variant' => 'neutral', 'type' => null])
@php
    $variant = $type ?? $variant;
    $styles = [
        'neutral' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'primary' => 'bg-brand-50 text-brand-700 ring-brand-200',
        'success' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        'warning' => 'bg-amber-50 text-amber-900 ring-amber-300',
        'danger' => 'bg-red-50 text-red-800 ring-red-200',
        'info' => 'bg-sky-50 text-sky-800 ring-sky-200',
        'free' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        'premium' => 'bg-gradient-to-r from-gold-50 to-amber-100 text-gold-700 ring-amber-300',
        'locked' => 'bg-slate-100 text-slate-600 ring-slate-300',
        'offer' => 'bg-gold-500 text-navy-950 ring-amber-300',
        'dark' => 'bg-white/10 text-white ring-white/25',
    ];
    $defaults = ['free' => 'Free', 'premium' => 'Premium', 'locked' => 'Locked'];
    $icons = ['premium' => 'star', 'locked' => 'lock'];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset '.($styles[$variant] ?? $styles['neutral'])]) }}>
    @isset($icons[$variant])<x-icon :name="$icons[$variant]" class="size-3.5" />@endisset
    {{ $slot->isEmpty() ? ($defaults[$variant] ?? '') : $slot }}
</span>
