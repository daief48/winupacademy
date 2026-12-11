@props(['percent' => 0, 'label' => 'Progress'])
<div {{ $attributes }}>
    <div class="h-2.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="{{ $label }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
        <div class="h-full rounded-full bg-brand-600" style="width: {{ max(0, min(100, (int) $percent)) }}%"></div>
    </div>
</div>
