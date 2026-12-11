@props(['for'])
@error($for)
    <p id="{{ $for }}-error" role="alert" {{ $attributes->merge(['class' => 'mt-1 text-sm text-red-600']) }}>{{ $message }}</p>
@enderror
