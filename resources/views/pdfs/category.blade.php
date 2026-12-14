@extends('layouts.app')
@section('title', $category->name.' · PDF library')
@section('meta_description', \Illuminate\Support\Str::limit($category->description ?: ('Documents in '.$category->name), 150))

@section('content')
<div class="container-page py-8 sm:py-12">
    <nav aria-label="Breadcrumb" class="mb-4 text-sm text-slate-600">
        <a href="{{ route('pdfs.index') }}" class="font-medium text-brand-700 hover:underline">PDF library</a>
        <span aria-hidden="true">/</span> <span class="text-slate-700">{{ $category->name }}</span>
    </nav>

    <h1 class="text-2xl font-extrabold sm:text-3xl">{{ $category->name }}</h1>
    @if ($category->description)<p class="mt-2 max-w-2xl text-slate-600">{{ $category->description }}</p>@endif

    @if ($pdfs->isEmpty())
        <div class="mt-8"><x-empty-state title="No documents here yet" icon="book" /></div>
    @else
        <ul class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" role="list">
            @foreach ($pdfs as $pdf)
                <li>
                    <a href="{{ route('pdfs.show', $pdf) }}"
                       class="group flex h-full flex-col rounded-3xl border border-line bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:shadow-lift">
                        <div class="flex items-start justify-between gap-3">
                            <span class="grid size-11 place-items-center rounded-2xl bg-slate-100 text-slate-600">
                                <x-icon name="book" class="size-6" />
                            </span>
                            @if ($pdf->isFree())
                                <x-badge type="free">Free</x-badge>
                            @else
                                <x-badge type="premium">Premium</x-badge>
                            @endif
                        </div>
                        <h2 class="mt-4 text-lg font-extrabold text-navy-900 group-hover:text-brand-700">{{ $pdf->title }}</h2>
                        @if ($pdf->description)<p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ \Illuminate\Support\Str::limit(strip_tags($pdf->description), 120) }}</p>@endif
                        <div class="mt-4 flex-1"></div>
                        <div class="flex items-center justify-between gap-3 border-t border-line pt-4">
                            <span class="text-sm font-bold text-navy-900">{{ $pdf->isFree() ? 'Free to read' : \App\Support\Money::format($pdf->price) }}</span>
                            <span class="inline-flex items-center gap-1 text-sm font-semibold text-brand-700">
                                {{ $pdf->isFree() ? 'Read' : 'View' }} <x-icon name="arrow-right" class="size-4 transition-transform group-hover:translate-x-0.5" />
                            </span>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="mt-8">{{ $pdfs->links() }}</div>
    @endif
</div>
@endsection
