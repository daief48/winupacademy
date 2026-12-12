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
                        @include('admin.settings._field', ['field' => $field, 'value' => $values[$field['key']] ?? null])
                    @endforeach
                </div>
            </x-card>
        @endforeach
        <x-admin.form-actions><x-button type="submit">Save settings</x-button></x-admin.form-actions>
    </form>
@endsection
