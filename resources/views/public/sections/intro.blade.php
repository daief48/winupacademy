@php
    $S = fn (string $k, $d = null) => \App\Models\Setting::get($k, $d);

    $eyebrow = $S('about.eyebrow') ?: 'About the course';
    $eyebrowBn = $S('about.eyebrow_bn') ?: 'কোর্স পরিচিতি';
    $aboutTitle = $S('about.title') ?: $course->title;
    $aboutSub = $S('about.subtitle') ?: $course->subtitle;
    $aboutBody = $S('about.body') ?: $course->description;

    // Stat cards: admin-configured ("Label | Value" lines with {tokens}) or auto Modules/Lessons/Quizzes.
    $quizTotal = $freeQuizzes->count() + $premiumQuizCount;
    $configured = $S('about.stats');
    if (is_array($configured) && count($configured)) {
        $tok = [
            '{modules}' => (string) $moduleCount,
            '{lessons}' => (string) $lessonCount,
            '{quizzes}' => (string) $quizTotal,
            '{students}' => (string) $S('stats.students'),
            '{minutes}' => (string) $totalMinutes,
        ];
        $cards = collect($configured)
            ->map(fn ($s) => ['label' => $s['label'] ?? '', 'value' => trim(strtr((string) ($s['value'] ?? ''), $tok))])
            ->filter(fn ($c) => $c['label'] !== '' && filled($c['value']) && $c['value'] !== '0')
            ->values();
    } else {
        $cards = collect([
            ['value' => $moduleCount, 'label' => 'Modules'],
            ['value' => $lessonCount, 'label' => 'Lessons'],
            ['value' => $quizTotal, 'label' => 'Quizzes'],
        ])->filter(fn ($c) => $c['value'])->values();
    }
@endphp
@if ($S('about.show', true))
    <section id="about-course" class="scroll-mt-20 py-16 sm:py-24">
        <div class="container-page grid grid-cols-1 gap-10 lg:grid-cols-12">
            <div class="max-w-2xl lg:col-span-5" data-reveal>
                <p class="inline-flex flex-wrap items-center gap-x-2 rounded-full bg-brand-50 px-3 py-1 text-xs font-bold tracking-widest text-brand-700 uppercase ring-1 ring-brand-100">
                    <span data-preview-key="about.eyebrow">{{ $eyebrow }}</span>
                    <span lang="bn" class="tracking-normal normal-case">&middot; <span data-preview-key="about.eyebrow_bn">{{ $eyebrowBn }}</span></span>
                </p>
                <h2 class="mt-4 text-3xl leading-[1.12] font-extrabold text-navy-900 sm:text-4xl lg:text-[2.75rem]" data-preview-key="about.title">{{ $aboutTitle }}</h2>
                @if (filled($aboutSub))
                    <p class="mt-4 text-base leading-relaxed text-slate-600 sm:text-lg" data-preview-key="about.subtitle">{{ $aboutSub }}</p>
                @endif
            </div>
            <div class="lg:col-span-7" data-reveal>
                @if (filled($aboutBody))
                    <div class="prose-winup text-base sm:text-lg">{!! \Illuminate\Support\Str::markdown($aboutBody, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
                @endif
                @if ($cards->isNotEmpty())
                    <dl class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ($cards as $card)
                            <div class="lift rounded-2xl border border-line bg-white p-4 text-center shadow-card">
                                <dd class="text-3xl font-extrabold text-brand-600 tabular-nums"><x-public.counter :value="$card['value']" /></dd>
                                <dt class="text-xs font-medium text-slate-600">{{ $card['label'] }}</dt>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </div>
        </div>
    </section>
@endif
