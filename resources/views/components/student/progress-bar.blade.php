@props(['percent' => 0, 'label' => 'Progress', 'tone' => 'brand'])
@php $pc = max(0, min(100, (int) $percent)); @endphp
<div {{ $attributes }}>
    <div class="h-2.5 overflow-hidden rounded-full {{ $tone === 'dark' ? 'bg-white/15' : 'bg-brand-50 ring-1 ring-inset ring-brand-100' }}" role="progressbar" aria-label="{{ $label }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
        <div class="st-bar h-full w-full rounded-full bg-gradient-to-r {{ $tone === 'dark' ? 'from-sky-glow to-cyan-300' : 'from-brand-600 to-accent' }}" style="--v: {{ $pc / 100 }}"></div>
    </div>
</div>
