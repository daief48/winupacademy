@props(['name', 'label' => null, 'value' => null, 'hint' => null, 'rows' => 4, 'required' => false])
@php $id = $attributes->get('id', $name); $invalid = $errors->has($name); @endphp
<div class="space-y-1.5">
    @if ($label)<x-label :for="$id" :required="$required">{{ $label }}</x-label>@endif
    <textarea name="{{ $name }}" id="{{ $id }}" rows="{{ $rows }}" @required($required)
        @if ($invalid) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
        {{ $attributes->except('id')->class([
            'block w-full rounded-xl border bg-white px-4 py-3 text-base text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none',
            'border-slate-300 hover:border-slate-400' => ! $invalid, 'border-red-500' => $invalid,
        ]) }}>{{ old($name, $value) }}</textarea>
    @if ($hint)<p class="text-xs text-slate-500">{{ $hint }}</p>@endif
    <x-error :for="$name" />
</div>
