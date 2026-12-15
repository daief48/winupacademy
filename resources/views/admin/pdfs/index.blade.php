@extends('layouts.admin')
@section('title', 'PDF documents')
@section('heading', 'PDF documents')
@section('actions')
    <x-button :href="route('admin.pdfs.bulk')" variant="outline" size="sm"><x-icon name="plus" class="size-4" /> Bulk upload</x-button>
    <x-button :href="route('admin.pdfs.create')" size="sm"><x-icon name="plus" class="size-4" /> New document</x-button>
@endsection

@section('content')
    <x-admin.search placeholder="Search documents by title" :filters="[
        ['name' => 'access', 'label' => 'Access', 'options' => ['free' => 'Free', 'premium' => 'Premium']],
        ['name' => 'category', 'label' => 'Category', 'options' => $categories],
        ['name' => 'status', 'label' => 'Status', 'options' => ['published' => 'Published', 'draft' => 'Draft']],
    ]" />

    @if ($pdfs->isEmpty())
        <x-empty-state title="No documents found" icon="book"><x-button :href="route('admin.pdfs.create')">New document</x-button></x-empty-state>
    @else
        <x-admin.table>
            <x-slot:head><th>Document</th><th>Category</th><th>Access</th><th>Price</th><th>Status</th><th class="text-right">Actions</th></x-slot:head>
            @foreach ($pdfs as $pdf)
                <tr>
                    <td class="font-medium text-navy-900">{{ $pdf->title }}</td>
                    <td class="text-slate-600">{{ $pdf->category?->name ?? '—' }}</td>
                    <td><x-badge :type="$pdf->access->value" /></td>
                    <td class="whitespace-nowrap">{{ $pdf->isFree() ? '—' : \App\Support\Money::format($pdf->price) }}</td>
                    <td><x-badge :variant="$pdf->is_published ? 'success' : 'neutral'">{{ $pdf->is_published ? 'Published' : 'Draft' }}</x-badge></td>
                    <td class="space-x-1 text-right whitespace-nowrap">
                        <a href="{{ route('pdfs.show', $pdf) }}" target="_blank" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">View</a>
                        <a href="{{ route('admin.pdfs.edit', $pdf) }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">Edit</a>
                        <x-admin.delete :action="route('admin.pdfs.destroy', $pdf)" :message="'Delete the document '.$pdf->title.'?'" />
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        {{ $pdfs->links() }}
    @endif
@endsection
