@extends('layouts.admin')
@section('title', 'Testimonials')
@section('heading', 'Testimonials')
@section('actions')<x-button :href="route('admin.testimonials.create')" size="sm"><x-icon name="plus" class="size-4" /> New testimonial</x-button>@endsection

@section('content')
    <x-admin.search placeholder="Search name or quote" :filters="[['name' => 'status', 'label' => 'Status', 'options' => ['published' => 'Published', 'draft' => 'Draft']]]" />
    @if ($testimonials->isEmpty())
        <x-empty-state title="No testimonials" icon="chat"><x-button :href="route('admin.testimonials.create')">New testimonial</x-button></x-empty-state>
    @else
        <x-admin.table>
            <x-slot:head><th>Name</th><th>Quote</th><th>Rating</th><th>Status</th><th class="text-right">Actions</th></x-slot:head>
            @foreach ($testimonials as $t)
                <tr>
                    <td class="font-medium text-navy-900">{{ $t->name }}<p class="text-xs font-normal text-slate-500">{{ $t->role }}</p></td>
                    <td class="max-w-md"><p class="line-clamp-2">{{ $t->quote }}</p></td>
                    <td>{{ $t->rating ? $t->rating.'/5' : '-' }}</td>
                    <td><x-badge :variant="$t->is_published ? 'success' : 'neutral'">{{ $t->is_published ? 'Published' : 'Draft' }}</x-badge>@if ($t->is_sample)<x-badge variant="warning" class="ml-1">Sample</x-badge>@endif</td>
                    <td class="space-x-1 text-right whitespace-nowrap">
                        <a href="{{ route('admin.testimonials.edit', $t) }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">Edit</a>
                        <x-admin.delete :action="route('admin.testimonials.destroy', $t)" message="Delete this testimonial?" />
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        {{ $testimonials->links() }}
    @endif
@endsection
