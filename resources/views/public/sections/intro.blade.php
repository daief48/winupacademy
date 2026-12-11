<section id="about-course" class="py-16 sm:py-24">
    <div class="container-page grid grid-cols-1 gap-10 lg:grid-cols-12">
        <x-public.section-heading class="lg:col-span-5" eyebrow="About the course" bn="কোর্স পরিচিতি" :title="$course->title" :subtitle="$course->subtitle" />
        <div class="lg:col-span-7" data-reveal>
            @if (filled($course->description))
                <div class="prose-winup text-base sm:text-lg">{!! \Illuminate\Support\Str::markdown($course->description, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
            @endif
            <dl class="mt-8 grid grid-cols-3 gap-3">
                @foreach ([[$moduleCount, 'Modules'], [$lessonCount, 'Lessons'], [$freeQuizzes->count() + $premiumQuizCount, 'Quizzes']] as [$n, $label])
                    @if ($n)
                        <div class="lift rounded-2xl border border-line bg-white p-4 text-center shadow-card">
                            <dd class="text-3xl font-extrabold text-brand-600 tabular-nums"><x-public.counter :value="$n" /></dd>
                            <dt class="text-xs font-medium text-slate-600">{{ $label }}</dt>
                        </div>
                    @endif
                @endforeach
            </dl>
        </div>
    </div>
</section>
