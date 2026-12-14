@extends('layouts.admin')
@section('title', 'PDF categories')
@section('heading', 'PDF categories')
@section('actions')<x-button :href="route('admin.pdf-categories.create')" size="sm"><x-icon name="plus" class="size-4" /> New category</x-button>@endsection

@section('content')
    <x-admin.search placeholder="Search categories by name" />

    @if ($categories->isEmpty())
        <x-empty-state title="No categories yet" icon="tag"><x-button :href="route('admin.pdf-categories.create')">New category</x-button></x-empty-state>
    @else
        <x-admin.table>
            <x-slot:head><th>Category</th><th>Documents</th><th>Status</th><th class="text-right">Actions</th></x-slot:head>
            @foreach ($categories as $category)
                <tr>
                    <td class="font-medium text-navy-900">{{ $category->name }}@if ($category->description)<p class="text-xs font-normal text-slate-500">{{ \Illuminate\Support\Str::limit($category->description, 80) }}</p>@endif</td>
                    <td>{{ $category->pdfs_count }}</td>
                    <td><x-badge :variant="$category->is_published ? 'success' : 'neutral'">{{ $category->is_published ? 'Published' : 'Hidden' }}</x-badge></td>
                    <td class="space-x-1 text-right whitespace-nowrap">
                        <a href="{{ route('admin.pdf-categories.edit', $category) }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">Edit</a>
                        <x-admin.delete :action="route('admin.pdf-categories.destroy', $category)" :message="'Delete the category '.$category->name.'? Its documents are kept.'" />
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        {{ $categories->links() }}
    @endif
@endsection
