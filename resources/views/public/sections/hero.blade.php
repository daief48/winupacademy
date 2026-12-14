@php
    $heroTitle = $isHome ? ($S('hero.title') ?: $course?->title ?: $S('site.name', config('app.name'))) : $course->title;
    $heroSub = $isHome ? ($S('hero.subtitle') ?: $course?->subtitle) : ($course->subtitle ?: $S('hero.subtitle'));
    $photo = $S('instructor.photo');
    $instructorName = $S('instructor.name', 'Instructor');
    $instructorTitle = $S('instructor.title') ?: 'Certified CBT&A Level 4 Trainer & Assessor';
    $students = $S('stats.students');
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
<section id="home-hero" class="on-dark bg-aurora relative -mt-[4.5rem] overflow-hidden pt-[4.5rem] text-white">
    <x-aurora />
    <div class="glow-orb top-16 -left-24 size-72 bg-accent/40" aria-hidden="true"></div>
    <div class="glow-orb -right-24 bottom-0 size-80 bg-cyan-400/30 [animation-delay:-3s]" aria-hidden="true"></div>

    <div class="container-page hero-scene relative">
        {{-- The whole hero leans together in 3D (data-tilt); layers float at different depths. --}}
        <div class="hero-stage grid grid-cols-1 items-center gap-10 py-12 sm:py-16 lg:grid-cols-12 lg:gap-8 lg:py-24" data-tilt="4">
            {{-- LEFT: copy (staggered reveal, slight forward depth) --}}
            <div class="lg:col-span-6 [transform-style:preserve-3d]" data-depth="24" data-stagger="110">
                <div class="flex flex-wrap items-center gap-2" data-reveal>
                    @if ($course)<span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3.5 py-1.5 text-xs font-semibold ring-1 ring-white/20"><x-icon name="academic" class="size-4 text-sky-glow" />{{ $course->title }}</span>@endif
                    @if ($course && ! $owns && $discountActive && $S('offer.enabled') && filled($S('offer.text')))
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-gold-500 px-3.5 py-1.5 text-xs font-bold text-navy-950 shadow-glow-amber"><x-icon name="tag" class="size-4" />{{ $S('offer.text') }}</span>
                    @endif
                </div>
                <h1 class="mt-6 text-4xl leading-[1.05] font-extrabold text-white sm:text-5xl lg:text-[3.75rem]" data-reveal data-preview-key="hero.title">{!! $titleHtml !!}</h1>
                @if ($heroSub)<p class="mt-5 max-w-xl text-base leading-relaxed text-slate-300 sm:text-lg" data-reveal data-preview-key="hero.subtitle">{{ $heroSub }}</p>@endif

                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center" data-reveal>
                    @if ($course)
                        @if ($owns)
                            <x-button :href="route('courses.show', $course)" variant="amber" size="xl">Go to course <x-icon name="arrow-right" class="size-5" /></x-button>
                        @else
                            <x-button :href="route('courses.enroll', $course)" variant="amber" size="xl">{{ $S('hero.cta_text') ?: 'Enroll Now' }} <x-icon name="arrow-right" class="size-5" /></x-button>
                        @endif
                    @endif
                    <x-button :href="route('quizzes.index')" variant="glass" size="xl"><span data-preview-key="hero.cta_secondary">{{ $S('hero.cta_secondary') ?: 'Try Free Quiz' }}</span></x-button>
                    @if ($course)
                        <a href="#curriculum" class="inline-flex items-center justify-center gap-2 rounded-full px-4 py-3.5 text-base font-semibold text-slate-200 underline-offset-4 transition hover:text-white hover:underline"><span data-preview-key="hero.curriculum_text">{{ $S('hero.curriculum_text') ?: 'View Course Curriculum' }}</span></a>
                    @endif
                    @if ($course && $course->brochure)
                        <a href="{{ asset($course->brochure) }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 rounded-full px-4 py-3.5 text-base font-semibold text-slate-200 underline-offset-4 transition hover:text-white hover:underline"><x-icon name="download" class="size-5" /> Download syllabus (PDF)</a>
                    @endif
                </div>

                @if ($course && ! $owns)
                    <p class="mt-6 text-sm text-slate-300" data-reveal>
                        From <span class="text-2xl font-extrabold text-white tabular-nums">{{ \App\Support\Money::format($currentPrice) }}</span>
                        @if ($discountActive)<span class="ml-1 text-slate-400 line-through">{{ \App\Support\Money::format($course->price) }}</span>@endif
                    </p>
                @endif
            </div>

            {{-- RIGHT: instructor photo + floating glass chips, each at its own 3D depth --}}
            <figure class="relative mx-auto max-w-sm [transform-style:preserve-3d] lg:col-span-6 lg:max-w-md" data-depth="60">
                @if ($photo)
                    {{-- glow (recedes) --}}
                    <div class="absolute -inset-5 rounded-[2.75rem] bg-gradient-to-br from-accent/50 via-cyan-300/20 to-transparent blur-3xl" data-depth="-40" aria-hidden="true"></div>
                    {{-- photo in a glass frame (comes forward) --}}
                    <div class="sheen relative rounded-[2rem] bg-gradient-to-br from-white/30 to-white/5 p-1.5 shadow-pop" data-depth="30">
                        <img src="{{ asset($photo) }}" alt="{{ $instructorName }}" width="480" height="560" fetchpriority="high"
                            class="aspect-[6/7] w-full rounded-[1.6rem] bg-navy-700 object-cover object-top">
                        <div class="pointer-events-none absolute inset-1.5 rounded-[1.6rem] ring-1 ring-white/20"></div>
                    </div>

                    <span class="absolute top-4 left-4 z-[2] rounded-full bg-gold-500 px-3 py-1 text-[0.7rem] font-bold text-navy-950 shadow-glow-amber" data-depth="130" data-preview-key="hero.badge_text">{{ $S('hero.badge_text') ?: 'Lead Instructor' }}</span>

                    {{-- floating chips pop furthest forward --}}
                    <div class="absolute top-16 -left-3 w-max sm:-left-9" data-depth="120">
                        <x-public.chip class="winup-float max-w-[14rem] !bg-white" icon="check" :label="$instructorTitle" tone="light" />
                    </div>
                    @if (filled($students))
                        <div class="absolute top-1/2 -right-3 w-max sm:-right-9" data-depth="135">
                            <x-public.chip class="winup-float [animation-delay:-2.5s] !bg-white" icon="users" :label="$S('hero.learners_label') ?: 'Learners'" tone="light">
                                <x-slot:value><x-public.counter :value="$students" /></x-slot:value>
                            </x-public.chip>
                        </div>
                    @endif
                    <figcaption class="glass !bg-white absolute -bottom-5 left-5 rounded-2xl px-4 py-3 text-navy-900 shadow-pop" data-depth="100">
                        <span class="block text-sm font-extrabold">{{ $instructorName }}</span>
                        <span class="block text-xs text-slate-600">{{ $instructorTitle }}</span>
                    </figcaption>
                @else
                    <div class="glass-strong grid aspect-[6/7] w-full place-items-center rounded-[2rem] bg-gradient-to-br from-brand-600/40 to-navy-900/40" data-depth="30">
                        <img src="{{ \App\Support\Brand::logo() }}" alt="{{ config('app.name') }}" class="h-12 w-auto brightness-0 invert">
                    </div>
                @endif
            </figure>
        </div>
    </div>
</section>
