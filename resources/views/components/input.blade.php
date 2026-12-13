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
    @if ($type === 'password')<div class="relative" x-data="{ show: false }">@endif
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}" @if ($current !== null) value="{{ $current }}" @endif
        @required($required) @if ($type === 'password') :type="show ? 'text' : 'password'" @endif @if ($invalid) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
        {{ $attributes->except('id')->class([
            'block w-full rounded-xl border bg-white px-4 py-3 text-base text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none disabled:bg-slate-100',
            'border-slate-300 hover:border-slate-400' => ! $invalid,
            'border-red-500' => $invalid,
            'pr-12 [&::-ms-reveal]:hidden' => $type === 'password',
        ]) }}>
    @if ($type === 'password')
        <button type="button" x-cloak @click="show = ! show" aria-controls="{{ $id }}" :aria-pressed="show.toString()"
            :aria-label="show ? 'Hide password' : 'Show password'" :title="show ? 'Hide password' : 'Show password'"
            class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-xl text-slate-500 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-brand-600">
            <span x-show="! show" aria-hidden="true"><x-icon name="eye" class="size-5" /></span>
            <span x-show="show" x-cloak aria-hidden="true"><x-icon name="eye-slash" class="size-5" /></span>
        </button>
    </div>@endif
    @if ($hint && ! $bare)<p class="text-xs text-slate-500">{{ $hint }}</p>@endif
    @unless ($bare)<x-error :for="$name" />@endunless
</div>
