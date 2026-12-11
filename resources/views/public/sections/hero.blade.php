@php
    $heroTitle = $isHome ? ($S('hero.title') ?: $course?->title ?: $S('site.name', config('app.name'))) : $course->title;
    $heroSub = $isHome ? ($S('hero.subtitle') ?: $course?->subtitle) : ($course->subtitle ?: $S('hero.subtitle'));
    $photo = $S('instructor.photo');
    $stats = array_filter([
        ['value' => $S('stats.students'), 'label' => 'Students', 'bn' => 'শিক্ষার্থী'],
        ['value' => $S('stats.graduates'), 'label' => 'Graduates', 'bn' => 'গ্র্যাজুয়েট'],
        ['value' => $S('stats.years'), 'label' => 'Years of experience', 'bn' => 'বছরের অভিজ্ঞতা'],
    ], fn ($s) => filled($s['value']));
@endphp
<section class="relative overflow-hidden bg-gradient-to-br from-navy-900 via-navy-800 to-brand-700 text-white">
    <div class="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full bg-accent/20 blur-3xl" aria-hidden="true"></div>
    <div class="container-page relative grid items-center gap-10 py-12 sm:py-16 grid-cols-1 lg:grid-cols-12 lg:py-24">
        <div class="lg:col-span-7" data-reveal>
            <div class="flex flex-wrap items-center gap-2">
                @if ($course)<span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold ring-1 ring-white/25"><x-icon name="academic" class="size-4" />{{ $course->title }}</span>@endif
                @if ($course && ! $owns && $discountActive && $S('offer.enabled') && filled($S('offer.text')))
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-gold-500 px-3 py-1 text-xs font-bold text-navy-950"><x-icon name="tag" class="size-4" />{{ $S('offer.text') }}</span>
                @endif
            </div>
            <h1 class="mt-5 text-3xl leading-tight font-extrabold tracking-tight text-white sm:text-4xl lg:text-5xl">{{ $heroTitle }}</h1>
            @if ($heroSub)<p class="mt-4 max-w-2xl text-base text-navy-100 sm:text-lg">{{ $heroSub }}</p>@endif

            <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                @if ($course)
                    @if ($owns)
                        <x-button :href="route('dashboard.course', $course)" variant="light" size="lg">Go to course <x-icon name="arrow-right" class="size-5" /></x-button>
                    @else
                        <x-button :href="route('checkout.show', $course)" variant="light" size="lg">Enroll Now <x-icon name="arrow-right" class="size-5" /></x-button>
                    @endif
                @endif
                <a href="{{ route('quizzes.index') }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-white/40 px-7 py-3.5 text-base font-semibold text-white transition hover:bg-white/10">Try Free Quiz</a>
                @if ($course)
                    <a href="#curriculum" class="inline-flex items-center justify-center gap-2 rounded-lg px-4 py-3.5 text-base font-semibold text-navy-100 underline-offset-4 transition hover:text-white hover:underline">View Course Curriculum</a>
                @endif
            </div>

            @if ($course && ! $owns)
                <p class="mt-5 text-sm text-navy-100">
                    From <span class="text-lg font-bold text-white">{{ \App\Support\Money::format($currentPrice) }}</span>
                    @if ($discountActive)<span class="ml-1 text-navy-200 line-through">{{ \App\Support\Money::format($course->price) }}</span>@endif
                </p>
            @endif

            @if ($stats)
                <dl class="mt-8 grid max-w-lg grid-cols-3 gap-4 border-t border-white/15 pt-6">
                    @foreach ($stats as $s)
                        <div>
                            <dd class="text-2xl font-extrabold text-white sm:text-3xl">{{ $s['value'] }}</dd>
                            <dt class="text-xs text-navy-200">{{ $s['label'] }} <span lang="bn">· {{ $s['bn'] }}</span></dt>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>

        <div class="lg:col-span-5" data-reveal style="--reveal-delay: 120ms">
            @if ($photo)
                <figure class="relative mx-auto max-w-sm">
                    <div class="absolute inset-0 translate-x-3 translate-y-3 rounded-3xl bg-accent/30" aria-hidden="true"></div>
                    <img src="{{ asset($photo) }}" alt="{{ $S('instructor.name', 'Instructor') }}" width="480" height="560" fetchpriority="high"
                        class="relative aspect-[6/7] w-full rounded-3xl bg-navy-700 object-cover object-top shadow-pop">
                    <figcaption class="winup-float absolute -bottom-5 left-4 rounded-xl bg-white px-4 py-3 text-navy-900 shadow-pop sm:-left-4">
                        <span class="block text-sm font-bold">{{ $S('instructor.name') }}</span>
                        <span class="block text-xs text-slate-600">{{ $S('instructor.title') }}</span>
                    </figcaption>
                </figure>
            @endif
        </div>
    </div>
</section>
