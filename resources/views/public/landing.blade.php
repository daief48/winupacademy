{{-- Landing sections shared by home (/) and course (/courses/{slug}). Expects LandingViewData::for() variables + $isHome. --}}
@php
    $S = fn (string $k, $d = null) => \App\Models\Setting::get($k, $d);
    $isHome = $isHome ?? false;
@endphp
<div class="pb-24 md:pb-0">
    @include('public.sections.hero')
    @include('public.sections.partners')
    {{-- A single course's deep-dive (about, outcomes, modules/syllabus, benefits) belongs on that
         course's own detail page — never on home, where we instead list every course. --}}
    @if ($course && ! $isHome)
        @include('public.sections.intro')
        @include('public.sections.outcomes')
        @include('public.sections.curriculum')
        @include('public.sections.benefits')
    @endif
    @include('public.sections.instructor')
    @include('public.sections.testimonials')
    {{-- Home lists every course (pick one → its own detail page to buy); a course page shows its own price. --}}
    @if ($isHome)
        @include('public.sections.courses-list')
    @elseif ($course)
        @include('public.sections.pricing')
    @endif
    {{-- Quizzes are a separate product: only advertise them on the home page, never inside a course. --}}
    @if ($isHome)
        @include('public.sections.quizzes')
    @endif
    @include('public.sections.compare')
    @include('public.sections.faq')
    @include('public.sections.contact')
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
