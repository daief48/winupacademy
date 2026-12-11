@props(['name', 'label' => null, 'value' => null, 'hint' => null, 'rows' => 4, 'required' => false])
@php $id = $attributes->get('id', $name); $invalid = $errors->has($name); @endphp
<div class="space-y-1.5">
    @if ($label)<x-label :for="$id" :required="$required">{{ $label }}</x-label>@endif
    <textarea name="{{ $name }}" id="{{ $id }}" rows="{{ $rows }}" @required($required)
        @if ($invalid) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
        {{ $attributes->except('id')->class([
            'block w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/25 focus:outline-none',
            'border-slate-300' => ! $invalid, 'border-red-500' => $invalid,
        ]) }}>{{ old($name, $value) }}</textarea>
    @if ($hint)<p class="text-xs text-slate-500">{{ $hint }}</p>@endif
    <x-error :for="$name" />
</div>
