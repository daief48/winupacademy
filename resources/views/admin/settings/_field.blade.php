{{-- One settings field. Expects $field (schema entry) and $value. Shared by the settings page and the landing studio. --}}
@php
    $id = \App\Services\Admin\SettingsSchema::id($field['key']);
    $live = ($field['live'] ?? false) ? $field['key'] : '';
@endphp
@switch($field['type'])
    @case('textarea')
        <div class="md:col-span-2">
            <x-textarea :name="$id" :label="$field['label']" :value="$value" :hint="$field['hint'] ?? null"
                :rows="($field['rules'][2] ?? '') === 'max:30000' ? 12 : 4" data-live="{{ $live }}" />
        </div>
        @break
    @case('partners')
    @case('stats')
        <div class="md:col-span-2">
            <x-textarea :name="$id" :label="$field['label']" :value="$value" :hint="$field['hint'] ?? null" rows="5" class="font-mono text-sm" />
        </div>
        @break
    @case('bool')
        <div class="md:col-span-2">
            <x-admin.toggle :name="$id" :label="$field['label']" :checked="(bool) $value" :hint="$field['hint'] ?? null" />
        </div>
        @break
    @case('image')
        <div class="space-y-2 md:col-span-2">
            <x-input :name="$id" :label="$field['label']" type="file" accept="image/png,image/jpeg,image/webp" :hint="$field['hint'] ?? null" />
            @if ($value)<img src="{{ asset($value) }}" alt="Current image" class="h-20 w-20 rounded-lg object-cover">@endif
        </div>
        @break
    @case('number')
        <x-input :name="$id" :label="$field['label']" type="number" min="0" :value="$value" :hint="$field['hint'] ?? null" required />
        @break
    @default
        <x-input :name="$id" :label="$field['label']" :value="$value" :hint="$field['hint'] ?? null" data-live="{{ $live }}" />
@endswitch
