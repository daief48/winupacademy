{{-- <x-input name="email" label="Email" type="email" required /> renders label + input + hint + error.
     Pass `bare` for just the <input>. Password values are never re-filled. --}}
@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null, 'bare' => false, 'required' => false])
@php
    $id = $attributes->get('id', str_replace(['[', ']', '.'], '_', $name));
    $invalid = $errors->has($name);
    $current = $type === 'password' ? null : old($name, $value);
@endphp
<div @class(['space-y-1.5' => ! $bare])>
    @if ($label && ! $bare)
        <x-label :for="$id" :required="$required">{{ $label }}</x-label>
    @endif
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}" @if ($current !== null) value="{{ $current }}" @endif
        @required($required) @if ($invalid) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
        {{ $attributes->except('id')->class([
            'block w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/25 focus:outline-none disabled:bg-slate-100',
            'border-slate-300' => ! $invalid,
            'border-red-500' => $invalid,
        ]) }}>
    @if ($hint && ! $bare)<p class="text-xs text-slate-500">{{ $hint }}</p>@endif
    @unless ($bare)<x-error :for="$name" />@endunless
</div>
