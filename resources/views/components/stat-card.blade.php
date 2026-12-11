@props(['label', 'value', 'hint' => null, 'icon' => null, 'href' => null])
@php $tag = $href ? 'a' : 'div'; @endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'flex items-center gap-4 rounded-2xl border border-line bg-white p-5 shadow-card'.($href ? ' lift hover:border-brand-300' : '')]) }}>
    @if ($icon)
        <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-glow"><x-icon :name="$icon" class="size-6" /></span>
    @endif
    <div class="min-w-0">
        <p class="text-sm text-slate-600">{{ $label }}</p>
        <p class="truncate text-2xl font-extrabold tracking-tight text-navy-900 tabular-nums">{{ $value }}</p>
        @if ($hint)<p class="text-xs text-slate-600">{{ $hint }}</p>@endif
    </div>
</{{ $tag }}>
