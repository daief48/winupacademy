{{-- Landing sections shared by home (/) and course (/courses/{slug}). Expects LandingViewData::for() variables + $isHome. --}}
@php
    $S = fn (string $k, $d = null) => \App\Models\Setting::get($k, $d);
    $isHome = $isHome ?? false;
@endphp
<div class="pb-24 md:pb-0">
    @if ($isHome)
        {{-- Home: the marketing hero, bands, every course, quizzes and support. --}}
        @include('public.sections.hero')
        @include('public.sections.partners')
        @include('public.sections.instructor')
        @include('public.sections.testimonials')
        @include('public.sections.courses-list')
        @include('public.sections.quizzes')
        @include('public.sections.compare')
        @include('public.sections.faq')
        @include('public.sections.contact')
    @elseif ($course)
        {{-- A course's own page stays lean: a compact header (like the quiz/inner pages), then the
             course content and a compact buy card. --}}
        <x-public.page-hero eyebrow="Course" :title="$course->title" :subtitle="$course->subtitle" />
        @include('public.sections.curriculum')
        @include('public.sections.course-downloads')
        @include('public.sections.course-buy')
    @endif
</div>

@if ($course && ! $isHome)
    {{-- Mobile conversion bar (hidden once the pricing card is on screen; 48px target, safe-area padding) --}}
    <div x-data="{ hide: false }" x-init="const p = document.getElementById('pricing'); if (p && 'IntersectionObserver' in window) new IntersectionObserver(([e]) => hide = e.isIntersecting, { threshold: 0.2 }).observe(p)"
        x-bind:class="hide ? 'translate-y-full opacity-0' : ''"
        class="glass fixed inset-x-0 bottom-0 z-30 rounded-none border-x-0 border-b-0 px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] transition duration-300 md:hidden">
        <div class="mx-auto flex max-w-xl items-center justify-between gap-3">
            @unless ($owns)
                <p class="leading-tight">
                    <span class="block text-xl font-extrabold text-navy-900 tabular-nums">{{ \App\Support\Money::format($currentPrice) }}</span>
                    @if ($discountActive)<span class="text-xs text-slate-600 line-through">{{ \App\Support\Money::format($course->price) }}</span>@endif
                </p>
            @endunless
            @if ($owns)
                <x-button :href="route('courses.show', $course)" size="lg" class="flex-1">Go to course</x-button>
            @else
                <x-button :href="route('courses.enroll', $course)" variant="amber" size="lg" class="flex-1">Enroll Now</x-button>
            @endif
        </div>
    </div>
@endif
