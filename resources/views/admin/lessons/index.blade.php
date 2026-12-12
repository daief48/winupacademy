@extends('layouts.admin')
@section('title', 'Lessons: '.$module->title)
@section('heading', $module->course->title.' / '.$module->title)
@section('actions')
    <x-button :href="route('admin.courses.modules.index', $module->course_id)" variant="outline" size="sm">Back to modules</x-button>
    <x-button :href="route('admin.modules.lessons.create', $module)" size="sm"><x-icon name="plus" class="size-4" /> New lesson</x-button>
@endsection

@section('content')
    @if ($lessons->isEmpty())
        <x-empty-state title="No lessons yet" icon="book"><x-button :href="route('admin.modules.lessons.create', $module)">New lesson</x-button></x-empty-state>
    @else
        <form method="POST" action="{{ route('admin.modules.lessons.reorder', $module) }}">
            @csrf @method('PATCH')
            <x-admin.table>
                <x-slot:head><th class="w-24">Order</th><th>Lesson</th><th>Minutes</th><th>Access</th><th class="text-right">Actions</th></x-slot:head>
                @foreach ($lessons as $lesson)
                    <tr>
                        <td><label class="sr-only" for="order-{{ $lesson->id }}">Order for {{ $lesson->title }}</label>
                            <input id="order-{{ $lesson->id }}" type="number" min="0" name="order[{{ $lesson->id }}]" value="{{ $lesson->sort }}" class="w-20 rounded-lg border border-slate-300 px-2 py-1 text-sm"></td>
                        <td class="font-medium text-navy-900">{{ $lesson->title }}</td>
                        <td>{{ $lesson->duration_minutes ?? '-' }}</td>
                        <td>@if ($lesson->is_preview)<x-badge variant="free">Free preview</x-badge>@else<x-badge variant="premium" />@endif</td>
                        <td class="space-x-1 text-right whitespace-nowrap">
                            <a href="{{ route('admin.lessons.edit', $lesson) }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">Edit</a>
                            <button type="submit" form="del-lesson-{{ $lesson->id }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-red-700 hover:bg-red-50">Delete</button>
                        </td>
                    </tr>
                @endforeach
            </x-admin.table>
            <div class="mt-3"><x-button type="submit" variant="secondary" size="sm">Save order</x-button></div>
        </form>
        @foreach ($lessons as $lesson)
            <form id="del-lesson-{{ $lesson->id }}" method="POST" action="{{ route('admin.lessons.destroy', $lesson) }}" x-data x-on:submit="if (! confirm(@js('Delete the lesson '.$lesson->title.'?'))) $event.preventDefault()">@csrf @method('DELETE')</form>
        @endforeach
    @endif
@endsection
