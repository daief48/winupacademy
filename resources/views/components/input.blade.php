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
            'block w-full rounded-xl border bg-white px-4 py-3 text-base text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none disabled:bg-slate-100',
            'border-slate-300 hover:border-slate-400' => ! $invalid,
            'border-red-500' => $invalid,
        ]) }}>
    @if ($hint && ! $bare)<p class="text-xs text-slate-500">{{ $hint }}</p>@endif
    @unless ($bare)<x-error :for="$name" />@endunless
</div>
