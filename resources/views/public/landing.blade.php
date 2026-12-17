{{-- Landing sections shared by home (/) and course (/courses/{slug}). Expects LandingViewData::for() variables + $isHome. --}}
@php
    $S = fn (string $k, $d = null) => \App\Models\Setting::get($k, $d);
    $isHome = $isHome ?? false;
    $showSection = fn (string $k) => \App\Support\LandingSections::visible($k);
@endphp
<div class="pb-24 md:pb-0">
    @if ($isHome)
        {{-- Home: the marketing hero, bands, every course, quizzes and support. Each section can be
             hidden by the admin at admin → Landing content → Section visibility. --}}
        @if ($showSection('hero'))
            @include('public.sections.hero')
        @endif
        @if ($showSection('partners'))
            @include('public.sections.partners')
        @endif
        @if ($showSection('instructor'))
            @include('public.sections.instructor')
        @endif
        @if ($showSection('testimonials'))
            @include('public.sections.testimonials')
        @endif
        @if ($showSection('courses-list'))
            @include('public.sections.courses-list')
        @endif
        @if ($showSection('quizzes'))
            @include('public.sections.quizzes')
        @endif
        @if ($showSection('compare'))
            @include('public.sections.compare')
        @endif
        @if ($showSection('faq'))
            @include('public.sections.faq')
        @endif
        @if ($showSection('contact'))
            @include('public.sections.contact')
        @endif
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
