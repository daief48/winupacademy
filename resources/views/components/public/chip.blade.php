{{-- Floating glass chip (hero photo badges). <x-public.chip icon="check" label="Certified trainer" value="optional big text" tone="light|dark" float /> --}}
@props(['icon' => 'check', 'label', 'value' => null, 'tone' => 'light', 'float' => false])
<div {{ $attributes->merge(['class' => 'flex items-center gap-3 rounded-2xl px-3.5 py-2.5 shadow-pop '.($tone === 'dark' ? 'glass-dark text-white' : 'glass text-navy-900').($float ? ' animate-float' : '')]) }}>
    <x-icon-tile :name="$icon" tone="{{ $tone === 'dark' ? 'brand' : 'brand' }}" class="!size-9 !rounded-xl" />
    <div class="leading-tight">
        @if ($value)<p class="text-base font-extrabold tabular-nums">{!! $value instanceof \Illuminate\Contracts\Support\Htmlable ? $value->toHtml() : e(html_entity_decode((string) $value, ENT_QUOTES)) !!}</p>@endif
        <p class="{{ $value ? 'text-xs '.($tone === 'dark' ? 'text-slate-300' : 'text-slate-600') : 'text-sm font-bold' }}">{{ html_entity_decode((string) $label, ENT_QUOTES) }}</p>
    </div>
</div>
