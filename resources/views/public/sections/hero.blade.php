@php
    $heroTitle = $isHome ? ($S('hero.title') ?: $course?->title ?: $S('site.name', config('app.name'))) : $course->title;
    $heroSub = $isHome ? ($S('hero.subtitle') ?: $course?->subtitle) : ($course->subtitle ?: $S('hero.subtitle'));
    $photo = $S('instructor.photo');
    // Gradient highlight: the part after ":" or, failing that, the last two words.
    $hl = null;
    if (str_contains($heroTitle, ': ')) {
        $hl = trim(\Illuminate\Support\Str::after($heroTitle, ': '));
    } else {
        $w = preg_split('/\s+/', trim($heroTitle));
        $hl = count($w) > 3 ? implode(' ', array_slice($w, -2)) : null;
    }
    $titleHtml = e($heroTitle);
    if ($hl && str_contains($heroTitle, $hl)) {
        $titleHtml = str_replace(e($hl), '<span class="text-gradient-light">'.e($hl).'</span>', $titleHtml);
    }
@endphp
<section class="on-dark bg-aurora relative -mt-[4.5rem] overflow-hidden pt-[4.5rem] text-white">
    <x-aurora />
    <div class="container-page relative grid grid-cols-1 items-center gap-12 py-12 sm:py-16 lg:grid-cols-12 lg:gap-8 lg:py-24">
        <div class="lg:col-span-7" data-reveal>
            <div class="flex flex-wrap items-center gap-2">
                @if ($course)<span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3.5 py-1.5 text-xs font-semibold ring-1 ring-white/20"><x-icon name="academic" class="size-4 text-sky-glow" />{{ $course->title }}</span>@endif
                @if ($course && ! $owns && $discountActive && $S('offer.enabled') && filled($S('offer.text')))
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-gold-500 px-3.5 py-1.5 text-xs font-bold text-navy-950 shadow-glow-amber"><x-icon name="tag" class="size-4" />{{ $S('offer.text') }}</span>
                @endif
            </div>
            <h1 class="mt-6 text-4xl leading-[1.05] font-extrabold text-white sm:text-5xl lg:text-[3.75rem]">{!! $titleHtml !!}</h1>
            @if ($heroSub)<p class="mt-5 max-w-xl text-base leading-relaxed text-slate-300 sm:text-lg">{{ $heroSub }}</p>@endif

            <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                @if ($course)
                    @if ($owns)
                        <x-button :href="route('dashboard.course', $course)" variant="amber" size="xl">Go to course <x-icon name="arrow-right" class="size-5" /></x-button>
                    @else
                        <x-button :href="route('checkout.show', $course)" variant="amber" size="xl">Enroll Now <x-icon name="arrow-right" class="size-5" /></x-button>
                    @endif
                @endif
                <x-button :href="route('quizzes.index')" variant="glass" size="xl">Try Free Quiz</x-button>
                @if ($course)
                    <a href="#curriculum" class="inline-flex items-center justify-center gap-2 rounded-full px-4 py-3.5 text-base font-semibold text-slate-200 underline-offset-4 transition hover:text-white hover:underline">View Course Curriculum</a>
                @endif
            </div>

            @if ($course && ! $owns)
                <p class="mt-6 text-sm text-slate-300">
                    From <span class="text-2xl font-extrabold text-white tabular-nums">{{ \App\Support\Money::format($currentPrice) }}</span>
                    @if ($discountActive)<span class="ml-1 text-slate-400 line-through">{{ \App\Support\Money::format($course->price) }}</span>@endif
                </p>
            @endif
        </div>

        <div class="relative lg:col-span-5" data-reveal="scale" style="--reveal-delay: 120ms">
            @if ($photo)
                <figure class="relative mx-auto max-w-sm lg:max-w-md">
                    <div class="absolute -inset-4 rounded-[2.5rem] bg-gradient-to-br from-accent/50 via-cyan-300/20 to-transparent blur-2xl" aria-hidden="true"></div>
                    <div class="relative rounded-[2rem] bg-gradient-to-br from-white/30 to-white/5 p-1.5 shadow-pop">
                        <img src="{{ asset($photo) }}" alt="{{ $S('instructor.name', 'Instructor') }}" width="480" height="560" fetchpriority="high"
                            class="aspect-[6/7] w-full rounded-[1.6rem] bg-navy-700 object-cover object-top">
                    </div>
                    <x-public.chip class="absolute top-6 -left-3 sm:-left-8" icon="check" :label="$S('instructor.title') ?: 'Certified trainer'" float tone="light" style="max-width: 14rem" />
                    @if (filled($S('stats.students')))
                        <x-public.chip class="absolute top-1/2 -right-3 sm:-right-8" icon="users" label="Learners" tone="light">
                            <x-slot:value><x-public.counter :value="$S('stats.students')" /></x-slot:value>
                        </x-public.chip>
                    @endif
                    <figcaption class="glass absolute -bottom-5 left-4 rounded-2xl px-4 py-3 text-navy-900 shadow-pop">
                        <span class="block text-sm font-extrabold">{{ $S('instructor.name') }}</span>
                        <span class="block text-xs text-slate-600">{{ $S('instructor.title') }}</span>
                    </figcaption>
                </figure>
            @endif
        </div>
    </div>
</section>
