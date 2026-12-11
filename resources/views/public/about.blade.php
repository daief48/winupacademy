@extends('layouts.app')
@php
    $S = fn (string $k, $d = null) => \App\Models\Setting::get($k, $d);
    $aboutTitle = $S('about.title', 'About '.config('app.name'));
@endphp
@section('title', $aboutTitle)
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) $S('about.body', '')), 160))
@section('content')
    @include('public.partials.seo', ['seoTitle' => $aboutTitle, 'seoDescription' => $S('about.body')])
    <div class="container-page grid gap-10 py-12 grid-cols-1 lg:grid-cols-12">
        <div class="lg:col-span-8" data-reveal>
            <p class="text-sm font-semibold tracking-wide text-brand-600 uppercase">About us <span lang="bn" class="ml-1 normal-case">&middot; আমাদের সম্পর্কে</span></p>
            <h1 class="mt-2 text-3xl font-bold text-navy-900 sm:text-4xl">{{ $aboutTitle }}</h1>
            <div class="prose-winup mt-6 text-lg">{!! \Illuminate\Support\Str::markdown((string) $S('about.body', ''), ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>

            @if (filled($S('instructor.name')))
                <div class="mt-10 flex flex-col gap-5 rounded-2xl bg-white p-6 shadow-card ring-1 ring-slate-100 sm:flex-row sm:items-center">
                    @if ($S('instructor.photo'))<img src="{{ asset($S('instructor.photo')) }}" alt="{{ $S('instructor.name') }}" loading="lazy" class="size-28 rounded-2xl bg-slate-200 object-cover object-top">@endif
                    <div>
                        <h2 class="text-xl font-bold text-navy-900">{{ $S('instructor.name') }}</h2>
                        <p class="font-medium text-brand-700">{{ $S('instructor.title') }}</p>
                        @if ($S('instructor.bio'))<p class="mt-2 text-slate-600">{{ $S('instructor.bio') }}</p>@endif
                    </div>
                </div>
            @endif
        </div>
        <aside class="lg:col-span-4" data-reveal>
            @include('public.partials.contact-details')
            <p class="mt-6 flex flex-wrap gap-3"><x-button :href="route('courses.index')">View courses</x-button><x-button :href="route('contact')" variant="outline">Contact us</x-button></p>
        </aside>
    </div>
@endsection
