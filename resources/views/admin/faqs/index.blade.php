@extends('layouts.admin')
@section('title', 'FAQs')
@section('heading', 'FAQs')
@section('actions')<x-button :href="route('admin.faqs.create')" size="sm"><x-icon name="plus" class="size-4" /> New FAQ</x-button>@endsection

@section('content')
    <x-admin.search placeholder="Search questions and answers" :filters="[['name' => 'status', 'label' => 'Status', 'options' => ['published' => 'Published', 'draft' => 'Draft']]]" />
    @if ($faqs->isEmpty())
        <x-empty-state title="No FAQs" icon="question"><x-button :href="route('admin.faqs.create')">New FAQ</x-button></x-empty-state>
    @else
        <x-admin.table>
            <x-slot:head><th class="w-16">Order</th><th>Question</th><th>Status</th><th class="text-right">Actions</th></x-slot:head>
            @foreach ($faqs as $f)
                <tr>
                    <td>{{ $f->sort }}</td>
                    <td class="font-medium text-navy-900">{{ $f->question }}<p class="line-clamp-1 text-xs font-normal text-slate-500">{{ $f->answer }}</p></td>
                    <td><x-badge :variant="$f->is_published ? 'success' : 'neutral'">{{ $f->is_published ? 'Published' : 'Draft' }}</x-badge></td>
                    <td class="space-x-1 text-right whitespace-nowrap">
                        <a href="{{ route('admin.faqs.edit', $f) }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">Edit</a>
                        <x-admin.delete :action="route('admin.faqs.destroy', $f)" message="Delete this FAQ?" />
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        {{ $faqs->links() }}
    @endif
@endsection
