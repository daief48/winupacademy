@extends('layouts.admin')
@section('title', 'Settings')
@section('heading', 'Site settings')

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf @method('PUT')
        @foreach ($groups as $group)
            <x-card :title="$group['title']">
                @isset($group['hint'])<p class="mb-4 text-sm text-slate-600">{{ $group['hint'] }}</p>@endisset
                <div class="grid gap-5 md:grid-cols-2">
                    @foreach ($group['fields'] as $field)
                        @php $id = \App\Services\Admin\SettingsSchema::id($field['key']); $value = $values[$field['key']] ?? null; @endphp
                        @switch($field['type'])
                            @case('textarea')
                                <div class="md:col-span-2"><x-textarea :name="$id" :label="$field['label']" :value="$value" :hint="$field['hint'] ?? null" :rows="($field['rules'][2] ?? '') === 'max:30000' ? 12 : 4" /></div>
                                @break
                            @case('partners')
                                <div class="md:col-span-2"><x-textarea :name="$id" :label="$field['label']" :value="$value" :hint="$field['hint'] ?? null" rows="5" /></div>
                                @break
                            @case('bool')
                                <div class="md:col-span-2"><x-admin.toggle :name="$id" :label="$field['label']" :checked="(bool) $value" :hint="$field['hint'] ?? null" /></div>
                                @break
                            @case('image')
                                <div class="space-y-2">
                                    <x-input :name="$id" :label="$field['label']" type="file" accept="image/png,image/jpeg,image/webp" :hint="$field['hint'] ?? null" />
                                    @if ($value)<img src="{{ asset($value) }}" alt="Current image" class="h-20 w-20 rounded-lg object-cover">@endif
                                </div>
                                @break
                            @case('number')
                                <x-input :name="$id" :label="$field['label']" type="number" min="0" :value="$value" :hint="$field['hint'] ?? null" required />
                                @break
                            @default
                                <x-input :name="$id" :label="$field['label']" :value="$value" :hint="$field['hint'] ?? null" />
                        @endswitch
                    @endforeach
                </div>
            </x-card>
        @endforeach
        <x-admin.form-actions><x-button type="submit">Save settings</x-button></x-admin.form-actions>
    </form>
@endsection
