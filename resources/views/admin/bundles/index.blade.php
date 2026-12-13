@extends('layouts.admin')
@section('title', 'Packages')
@section('heading', 'Quiz packages')
@section('actions')<x-button :href="route('admin.bundles.create')" size="sm"><x-icon name="plus" class="size-4" /> New package</x-button>@endsection

@section('content')
    <x-admin.search placeholder="Search packages by title" />

    @if ($bundles->isEmpty())
        <x-empty-state title="No packages yet" description="Bundle a few paid quizzes together and sell them for one price." icon="tag">
            <x-button :href="route('admin.bundles.create')">New package</x-button>
        </x-empty-state>
    @else
        <x-admin.table>
            <x-slot:head><th>Package</th><th>Quizzes</th><th>Price</th><th>Status</th><th class="text-right">Actions</th></x-slot:head>
            @foreach ($bundles as $bundle)
                <tr>
                    <td class="font-medium text-navy-900">{{ $bundle->title }}</td>
                    <td>{{ $bundle->quizzes_count }}</td>
                    <td>{{ \App\Support\Money::format($bundle->price) }}</td>
                    <td><x-badge :variant="$bundle->is_published ? 'success' : 'neutral'">{{ $bundle->is_published ? 'Published' : 'Draft' }}</x-badge></td>
                    <td class="space-x-1 text-right whitespace-nowrap">
                        <a href="{{ route('admin.bundles.edit', $bundle) }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">Edit</a>
                        <x-admin.delete :action="route('admin.bundles.destroy', $bundle)" :message="'Delete the package '.$bundle->title.'? Past orders are kept.'" />
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        {{ $bundles->links() }}
    @endif
@endsection
