@extends('layouts.app')
@php
    $S = fn (string $k, $d = null) => \App\Models\Setting::get($k, $d);
    $aboutTitle = $S('about.title', 'About '.config('app.name'));
    $pillars = [
        ['icon' => 'book', 'tone' => 'brand', 'title' => 'Guided lessons', 'text' => 'Courses are organised into modules and lessons, so you always know what comes next.'],
        ['icon' => 'clipboard', 'tone' => 'cyan', 'title' => 'Practice quizzes', 'text' => 'Check what you have understood and see where you need another look.'],
        ['icon' => 'chart', 'tone' => 'amber', 'title' => 'Track your progress', 'text' => 'Your dashboard keeps your lessons and quiz attempts in one place.'],
    ];
@endphp
@section('title', $aboutTitle)
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) $S('about.body', '')), 160))
@section('content')
    @include('public.partials.seo', ['seoTitle' => $aboutTitle, 'seoDescription' => $S('about.body')])
    <x-public.page-hero eyebrow="About us" :title="$aboutTitle" :subtitle="$S('about.subtitle')">
        <x-button :href="route('courses.index')" variant="amber" size="lg">View courses <x-icon name="arrow-right" class="size-5" /></x-button>
        <x-button :href="route('contact')" variant="glass" size="lg">Contact us</x-button>
    </x-public.page-hero>

    <div class="bg-dots">
        <ul class="container-page grid grid-cols-1 gap-5 pt-12 sm:pt-16 md:grid-cols-3">
            @foreach ($pillars as $p)
                <li class="lift spotlight rounded-3xl border border-line bg-white p-6 shadow-card" data-reveal style="--reveal-delay: {{ $loop->index * 100 }}ms">
                    <x-icon-tile :name="$p['icon']" :tone="$p['tone']" size="lg" />
                    <h2 class="mt-5 text-lg font-bold text-navy-900">{{ $p['title'] }}</h2>
                    <p class="mt-2 leading-relaxed text-slate-600">{{ $p['text'] }}</p>
                </li>
            @endforeach
        </ul>
    </div>

    @if (filled($S('about.body')))
        <section class="pt-16 sm:pt-20">
            <div class="container-page grid grid-cols-1 gap-10 lg:grid-cols-12">
                <div class="lg:col-span-7" data-reveal>
                    <p class="inline-flex rounded-full bg-brand-50 px-3 py-1 text-xs font-bold tracking-widest text-brand-700 uppercase ring-1 ring-brand-100">Our story</p>
                    <h2 class="mt-4 text-3xl font-extrabold text-navy-900 sm:text-4xl">Who <span class="text-gradient">we are</span></h2>
                    <div class="prose-winup mt-4 text-lg">{!! \Illuminate\Support\Str::markdown((string) $S('about.body'), ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
                </div>
                <aside class="lg:col-span-5" data-reveal="right">
                    <div class="rounded-3xl border border-line bg-white p-6 shadow-lift sm:p-8">
                        <h2 class="text-xl font-bold text-navy-900">Get in touch</h2>
                        <ul class="mt-5 space-y-4">
                            @foreach ([['phone', 'Phone', $S('contact.phone'), 'tel:'.preg_replace('/[^+\d]/', '', (string) $S('contact.phone'))], ['mail', 'Email', $S('contact.email'), 'mailto:'.$S('contact.email')], ['map-pin', 'Address', $S('contact.address'), null]] as [$icon, $label, $value, $href])
                                @continue(blank($value))
                                <li class="flex items-center gap-4">
                                    <x-icon-tile :name="$icon" tone="soft" />
                                    <span class="min-w-0">
                                        <span class="block text-xs font-bold tracking-widest text-slate-600 uppercase">{{ $label }}</span>
                                        @if ($href)
                                            <a href="{{ $href }}" class="block font-semibold break-words text-navy-900 hover:text-brand-700">{{ $value }}</a>
                                        @else
                                            <span class="block font-semibold text-navy-900">{{ $value }}</span>
                                        @endif
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                        <x-button :href="route('contact')" class="mt-6" block>Send us a message</x-button>
                    </div>
                </aside>
            </div>
        </section>
    @endif

    @include('public.sections.instructor')
@endsection
