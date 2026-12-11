{{-- Landing sections shared by home (/) and course (/courses/{slug}). Expects LandingViewData::for() variables + $isHome. --}}
@php
    $S = fn (string $k, $d = null) => \App\Models\Setting::get($k, $d);
    $isHome = $isHome ?? false;
@endphp
<div class="pb-20 md:pb-0">
    @include('public.sections.hero')
    @include('public.sections.partners')
    @if ($course)
        @include('public.sections.intro')
        @include('public.sections.outcomes')
        @include('public.sections.curriculum')
        @include('public.sections.benefits')
    @endif
    @include('public.sections.instructor')
    @include('public.sections.testimonials')
    @if ($course)
        @include('public.sections.pricing')
    @endif
    @include('public.sections.quizzes')
    @include('public.sections.compare')
    @include('public.sections.faq')
    @include('public.sections.contact')
</div>

@if ($course)
    {{-- Mobile conversion bar --}}
    <div class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 px-4 py-3 shadow-pop backdrop-blur md:hidden">
        <div class="mx-auto flex max-w-xl items-center justify-between gap-3">
            @unless ($owns)
                <p class="leading-tight">
                    <span class="block text-lg font-bold text-navy-900">{{ \App\Support\Money::format($currentPrice) }}</span>
                    @if ($discountActive)<span class="text-xs text-slate-500 line-through">{{ \App\Support\Money::format($course->price) }}</span>@endif
                </p>
            @endunless
            @if ($owns)
                <x-button :href="route('dashboard.course', $course)" class="flex-1">Go to course</x-button>
            @else
                <x-button :href="route('checkout.show', $course)" class="flex-1">Enroll Now</x-button>
            @endif
        </div>
    </div>
@endif
