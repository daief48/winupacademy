@extends('layouts.app')
@section('title', 'PDF library')
@section('meta_description', 'Browse our library of study documents and notes — read free resources online, and unlock premium documents.')

@section('content')
<x-public.page-hero eyebrow="PDF library" title="Study documents and notes" highlight="documents" subtitle="Browse by category and read online. Some documents are free; premium ones unlock after a quick purchase. Everything is read-only, right in your browser." />

<div class="container-page py-8 sm:py-12">
    @if ($categories->isEmpty() && ! $uncategorised)
        <x-empty-state title="No documents yet" description="Check back soon — new study material is on the way." icon="book" />
    @else
        <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3" role="list">
            @foreach ($categories as $category)
                <li>
                    <a href="{{ route('pdfs.category', $category) }}"
                       class="group flex h-full flex-col rounded-3xl border border-line bg-white p-6 shadow-card transition hover:-translate-y-0.5 hover:shadow-lift">
                        <span class="grid size-12 place-items-center rounded-2xl bg-brand-50 text-brand-700 ring-1 ring-brand-100">
                            <x-icon name="book" class="size-6" />
                        </span>
                        <h2 class="mt-4 text-lg font-extrabold text-navy-900 group-hover:text-brand-700">{{ $category->name }}</h2>
                        @if ($category->description)<p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $category->description }}</p>@endif
                        <div class="mt-4 flex-1"></div>
                        <span class="inline-flex items-center gap-1 text-sm font-semibold text-brand-700">
                            {{ $category->pdfs_count }} {{ \Illuminate\Support\Str::plural('document', $category->pdfs_count) }}
                            <x-icon name="arrow-right" class="size-4 transition-transform group-hover:translate-x-0.5" />
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</div>
@endsection
