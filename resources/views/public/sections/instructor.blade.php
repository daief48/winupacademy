@if (filled($S('instructor.name')))
    <section id="instructor" class="scroll-mt-20 py-16 sm:py-24">
        <div class="container-page">
            <div class="on-dark bg-aurora-soft relative grid grid-cols-1 items-center gap-10 overflow-hidden rounded-[2rem] p-6 text-white shadow-lift sm:p-10 lg:grid-cols-12 lg:p-14">
                <x-aurora :blobs="false" />
                @if ($S('instructor.photo'))
                    <div class="sheen relative lg:col-span-4 [transform-style:preserve-3d]" data-tilt="9">
                        <div class="absolute -inset-3 rounded-[2rem] bg-gradient-to-br from-accent/40 to-cyan-300/10 blur-2xl" aria-hidden="true"></div>
                        <img src="{{ asset($S('instructor.photo')) }}" alt="{{ $S('instructor.name') }}" loading="lazy" width="400" height="460" data-depth="55"
                            class="relative mx-auto aspect-[6/7] w-full max-w-xs rounded-3xl bg-navy-700 object-cover object-top ring-4 ring-white/15">
                    </div>
                @endif
                <div class="relative lg:col-span-8" data-reveal>
                    <p class="inline-flex flex-wrap items-center gap-x-2 rounded-full bg-white/10 px-3 py-1 text-xs font-bold tracking-widest text-sky-glow uppercase ring-1 ring-white/15">Your instructor <span lang="bn" class="tracking-normal normal-case">&middot; প্রশিক্ষক</span></p>
                    <h2 class="mt-4 text-3xl font-extrabold text-white sm:text-4xl" data-preview-key="instructor.name">{{ $S('instructor.name') }}</h2>
                    @if ($S('instructor.title'))<p class="mt-2 text-lg font-semibold text-sky-glow" data-preview-key="instructor.title">{{ $S('instructor.title') }}</p>@endif
                    @if ($S('instructor.bio'))
                        <p class="relative mt-6 max-w-2xl text-lg leading-relaxed text-slate-200"><span class="absolute -top-6 -left-1 font-serif text-6xl leading-none text-sky-glow/40" aria-hidden="true">&ldquo;</span>{{ $S('instructor.bio') }}</p>
                    @endif
                    <div class="mt-7 flex flex-wrap gap-2.5">
                        @foreach (array_filter([[$S('stats.years'), 'years of experience', 'clock'], [$S('stats.graduates'), 'graduates', 'academic']], fn ($c) => filled($c[0])) as [$val, $lab, $ic])
                            <x-public.chip tone="dark" :icon="$ic" :label="$lab" :value="$val" />
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>
@endif
