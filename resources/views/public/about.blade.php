@extends('layouts.app')
@php
    $S = fn (string $k, $d = null) => \App\Models\Setting::get($k, $d);
    $aboutTitle = $S('about.title', 'About '.config('app.name'));
@endphp
@section('title', $aboutTitle)
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) $S('about.body', '')), 160))
@section('content')
    @include('public.partials.seo', ['seoTitle' => $aboutTitle, 'seoDescription' => $S('about.body')])
    <x-public.page-hero eyebrow="About us" bn="আমাদের সম্পর্কে" :title="$aboutTitle" />
    <div class="container-page grid grid-cols-1 gap-10 py-14 lg:grid-cols-12">
        <div class="lg:col-span-8" data-reveal>
            <div class="prose-winup mt-6 text-lg">{!! \Illuminate\Support\Str::markdown((string) $S('about.body', ''), ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>

            @if (filled($S('instructor.name')))
                <div class="mt-10 flex flex-col gap-5 rounded-3xl border border-line bg-white p-6 shadow-card sm:flex-row sm:items-center">
                    @if ($S('instructor.photo'))<img src="{{ asset($S('instructor.photo')) }}" alt="{{ $S('instructor.name') }}" loading="lazy" class="size-28 rounded-2xl ring-2 ring-brand-100 bg-slate-200 object-cover object-top">@endif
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
