{{-- <x-select name="type" label="Type" :options="['single' => 'Single']" :value="$q->type" /> or put <option>s in the slot. --}}
@props(['name', 'label' => null, 'options' => null, 'value' => null, 'hint' => null, 'required' => false, 'placeholder' => null])
@php $id = $attributes->get('id', $name); $invalid = $errors->has($name); $current = (string) old($name, $value instanceof \BackedEnum ? $value->value : $value); @endphp
<div class="space-y-1.5">
    @if ($label)<x-label :for="$id" :required="$required">{{ $label }}</x-label>@endif
    <select name="{{ $name }}" id="{{ $id }}" @required($required)
        @if ($invalid) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
        {{ $attributes->except('id')->class([
            'block w-full rounded-xl border bg-white px-4 py-3 text-base text-slate-900 shadow-sm transition focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none',
            'border-slate-300 hover:border-slate-400' => ! $invalid, 'border-red-500' => $invalid,
        ]) }}>
        @if ($placeholder)<option value="">{{ $placeholder }}</option>@endif
        @if ($options)
            @foreach ($options as $key => $text)
                <option value="{{ $key }}" @selected((string) $key === $current)>{{ $text }}</option>
            @endforeach
        @else
            {{ $slot }}
        @endif
    </select>
    @if ($hint)<p class="text-xs text-slate-500">{{ $hint }}</p>@endif
    <x-error :for="$name" />
</div>
