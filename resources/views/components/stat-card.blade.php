@props(['label', 'value', 'hint' => null, 'icon' => null, 'href' => null])
@php $tag = $href ? 'a' : 'div'; @endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'flex items-center gap-4 rounded-2xl border border-slate-200/70 bg-white p-5 shadow-card'.($href ? ' transition hover:border-brand-300' : '')]) }}>
    @if ($icon)
        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icon :name="$icon" class="size-6" /></span>
    @endif
    <div class="min-w-0">
        <p class="text-sm text-slate-500">{{ $label }}</p>
        <p class="truncate text-2xl font-bold text-navy-900">{{ $value }}</p>
        @if ($hint)<p class="text-xs text-slate-500">{{ $hint }}</p>@endif
    </div>
</{{ $tag }}>
