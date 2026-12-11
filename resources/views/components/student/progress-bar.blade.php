@props(['percent' => 0, 'label' => 'Progress'])
<div {{ $attributes }}>
    <div class="h-2.5 overflow-hidden rounded-full bg-brand-50 ring-1 ring-inset ring-brand-100" role="progressbar" aria-label="{{ $label }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
        <div class="h-full rounded-full bg-gradient-to-r from-brand-600 to-accent transition-[width] duration-700" style="width: {{ max(0, min(100, (int) $percent)) }}%"></div>
    </div>
</div>
