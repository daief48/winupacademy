@extends('layouts.app')
@section('title', $pdf->title)
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($pdf->description ?: $pdf->title), 150))

@section('content')
<div class="container-page py-8 sm:py-12">
    <nav aria-label="Breadcrumb" class="mb-4 text-sm text-slate-600">
        <a href="{{ route('pdfs.index') }}" class="font-medium text-brand-700 hover:underline">PDF library</a>
        @if ($pdf->category)
            <span aria-hidden="true">/</span>
            <a href="{{ route('pdfs.category', $pdf->category) }}" class="font-medium text-brand-700 hover:underline">{{ $pdf->category->name }}</a>
        @endif
        <span aria-hidden="true">/</span> <span class="text-slate-700">{{ $pdf->title }}</span>
    </nav>

    <div class="mx-auto grid max-w-4xl gap-6 lg:grid-cols-5">
        <div class="lg:col-span-3">
            <x-card class="!rounded-3xl shadow-lift">
                <div class="flex items-center gap-2">
                    @if ($pdf->isFree())<x-badge type="free">Free</x-badge>@else<x-badge type="premium">Premium</x-badge>@endif
                    @if ($pdf->category)<span class="text-xs font-semibold text-slate-500">{{ $pdf->category->name }}</span>@endif
                </div>
                <h1 class="mt-3 text-2xl font-extrabold sm:text-3xl">{{ $pdf->title }}</h1>
                @if ($pdf->description)
                    <div class="prose prose-slate mt-4 max-w-none text-sm text-slate-700">{!! nl2br(e($pdf->description)) !!}</div>
                @endif
            </x-card>
        </div>

        <aside class="lg:col-span-2">
            <x-card class="!rounded-3xl">
                <p class="text-3xl font-extrabold text-slate-900">{{ $pdf->isFree() ? 'Free' : \App\Support\Money::format($pdf->price) }}</p>
                <p class="mt-1 text-xs text-slate-500">Read-only in your browser. Downloading is disabled.</p>

                @if ($canRead)
                    <x-button :href="route('pdfs.read', $pdf)" size="lg" block class="mt-5">Read now <x-icon name="arrow-right" class="size-4" /></x-button>
                @else
                    <x-button :href="route('pdfs.buy', $pdf)" variant="amber" size="lg" block class="mt-5">Buy to read <x-icon name="arrow-right" class="size-4" /></x-button>
                    <p class="mt-3 text-center text-xs text-slate-500">After your payment is approved, log in to read this document.</p>
                    @guest
                        <p class="mt-2 text-center text-sm text-slate-600">Already bought it? <a class="font-semibold text-brand-700 hover:underline" href="{{ route('login') }}">Log in</a></p>
                    @endguest
                @endif
            </x-card>
        </aside>
    </div>
</div>
@endsection
