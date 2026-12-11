@props(['name', 'label' => null, 'value' => '1', 'checked' => false])
@php $id = $attributes->get('id', $name.'_'.$value); @endphp
<div>
    <label for="{{ $id }}" class="inline-flex items-center gap-2.5 text-sm text-slate-700">
        <input type="checkbox" name="{{ $name }}" id="{{ $id }}" value="{{ $value }}" @checked(old($name, $checked))
            {{ $attributes->except('id')->merge(['class' => 'size-4 rounded-md border-slate-300 text-brand-600 focus:ring-2 focus:ring-brand-600/30']) }}>
        <span>{{ $label ?? $slot }}</span>
    </label>
    <x-error :for="$name" />
</div>
