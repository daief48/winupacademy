{{-- Checkbox that keeps an unchecked state after a validation error: <x-admin.toggle name="is_published" label="Published" :checked="$model->is_published" /> --}}
@props(['name', 'label', 'checked' => false, 'hint' => null])
@php $on = session()->hasOldInput() ? old($name) !== null : (bool) $checked; $id = 'toggle_'.$name; @endphp
<div>
    <label for="{{ $id }}" class="inline-flex items-center gap-2.5 text-sm text-slate-700">
        <input type="checkbox" name="{{ $name }}" id="{{ $id }}" value="1" @checked($on) class="size-4 rounded border-slate-300 text-brand-600 focus:ring-2 focus:ring-brand-600/30">
        <span>{{ $label }}</span>
    </label>
    @if ($hint)<p class="ml-6.5 text-xs text-slate-500">{{ $hint }}</p>@endif
    <x-error :for="$name" />
</div>
