@extends('layouts.app')
@section('title', 'Reading · '.$pdf->title)
@section('meta_description', 'Read this document online.')

@section('content')
<div class="container-page py-6">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <nav aria-label="Breadcrumb" class="text-sm text-slate-600">
                <a href="{{ route('pdfs.index') }}" class="font-medium text-brand-700 hover:underline">PDF library</a>
                @if ($pdf->category)
                    <span aria-hidden="true">/</span>
                    <a href="{{ route('pdfs.category', $pdf->category) }}" class="font-medium text-brand-700 hover:underline">{{ $pdf->category->name }}</a>
                @endif
            </nav>
            <h1 class="truncate text-xl font-extrabold text-navy-900">{{ $pdf->title }}</h1>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">
            <x-icon name="lock" class="size-3.5" /> Read-only · download disabled
        </span>
    </div>

    {{-- View-only: the file is streamed through a gated route and shown with the browser toolbar hidden.
         (In-browser viewing can never be fully copy-proof, but there is no download/print button here.) --}}
    <div class="overflow-hidden rounded-2xl border border-line bg-slate-800 shadow-lift" oncontextmenu="return false">
        <iframe
            src="{{ route('pdfs.stream', $pdf) }}#toolbar=0&amp;navpanes=0&amp;scrollbar=1&amp;view=FitH"
            title="{{ $pdf->title }}"
            class="h-[82vh] w-full"
            loading="lazy"></iframe>
    </div>
</div>
@endsection
