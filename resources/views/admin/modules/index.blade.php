@extends('layouts.admin')
@section('title', 'Modules: '.$course->title)
@section('heading', 'Curriculum: '.$course->title)
@section('actions')
    <x-button :href="route('admin.courses.edit', $course)" variant="outline" size="sm">Course settings</x-button>
    <x-button :href="route('admin.courses.modules.create', $course)" size="sm"><x-icon name="plus" class="size-4" /> New module</x-button>
@endsection

@section('content')
    @if ($modules->isEmpty())
        <x-empty-state title="No modules yet" description="Modules group lessons into sections." icon="book"><x-button :href="route('admin.courses.modules.create', $course)">New module</x-button></x-empty-state>
    @else
        <form method="POST" action="{{ route('admin.courses.modules.reorder', $course) }}">
            @csrf @method('PATCH')
            <x-admin.table>
                <x-slot:head><th class="w-24">Order</th><th>Module</th><th>Lessons</th><th>Quizzes</th><th class="text-right">Actions</th></x-slot:head>
                @foreach ($modules as $module)
                    <tr>
                        <td><label class="sr-only" for="order-{{ $module->id }}">Order for {{ $module->title }}</label>
                            <input id="order-{{ $module->id }}" type="number" min="0" name="order[{{ $module->id }}]" value="{{ $module->sort }}" class="w-20 rounded-lg border border-slate-300 px-2 py-1 text-sm"></td>
                        <td class="font-medium text-navy-900">{{ $module->title }}</td>
                        <td>{{ $module->lessons_count }}</td>
                        <td>{{ $module->quizzes_count }}</td>
                        <td class="space-x-1 text-right whitespace-nowrap">
                            <a href="{{ route('admin.modules.lessons.index', $module) }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">Lessons</a>
                            <a href="{{ route('admin.modules.edit', $module) }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">Edit</a>
                            <button type="submit" form="del-module-{{ $module->id }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-red-700 hover:bg-red-50">Delete</button>
                        </td>
                    </tr>
                @endforeach
            </x-admin.table>
            <div class="mt-3"><x-button type="submit" variant="secondary" size="sm">Save order</x-button></div>
        </form>
        @foreach ($modules as $module)
            <form id="del-module-{{ $module->id }}" method="POST" action="{{ route('admin.modules.destroy', $module) }}" x-data x-on:submit="if (! confirm(@js('Delete the module '.$module->title.' and all its lessons?'))) $event.preventDefault()">@csrf @method('DELETE')</form>
        @endforeach
    @endif
@endsection
