@props(['type' => 'info', 'title' => null, 'dismissible' => false])
@php
    $styles = [
        'info' => 'border-sky-200 bg-sky-50 text-sky-900 [--bar:#0284c7]',
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-900 [--bar:#059669]',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-900 [--bar:#d97706]',
        'error' => 'border-red-200 bg-red-50 text-red-900 [--bar:#dc2626]',
    ];
    $icons = ['info' => 'info', 'success' => 'check', 'warning' => 'info', 'error' => 'x'];
@endphp
<div x-data="{ open: true }" x-show="open" role="{{ $type === 'error' ? 'alert' : 'status' }}"
    {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-2xl border border-l-4 border-l-[var(--bar)] px-4 py-3 text-sm shadow-sm '.($styles[$type] ?? $styles['info'])]) }}>
    <x-icon :name="$icons[$type] ?? 'info'" class="mt-0.5 size-5 shrink-0" />
    <div class="min-w-0 flex-1">
        @if ($title)<p class="font-semibold">{{ $title }}</p>@endif
        <div>{{ $slot }}</div>
    </div>
    @if ($dismissible)
        <button type="button" x-on:click="open = false" class="rounded-full p-1 hover:bg-black/5" aria-label="Dismiss"><x-icon name="x" class="size-4" /></button>
    @endif
</div>
