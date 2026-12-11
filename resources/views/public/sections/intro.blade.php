<section id="about-course" class="py-14 sm:py-20">
    <div class="container-page grid gap-10 grid-cols-1 lg:grid-cols-12">
        <x-public.section-heading class="lg:col-span-5" eyebrow="About the course" bn="কোর্স পরিচিতি" :title="$course->title" :subtitle="$course->subtitle" />
        <div class="lg:col-span-7" data-reveal>
            @if (filled($course->description))
                <div class="prose-winup text-base sm:text-lg">{!! \Illuminate\Support\Str::markdown($course->description, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
            @endif
            <dl class="mt-6 grid grid-cols-3 gap-3">
                @foreach ([[$moduleCount, 'Modules'], [$lessonCount, 'Lessons'], [$freeQuizzes->count() + $premiumQuizCount, 'Quizzes']] as [$n, $label])
                    @if ($n)
                        <div class="rounded-xl bg-white p-4 text-center shadow-card ring-1 ring-slate-100">
                            <dd class="text-2xl font-extrabold text-brand-600">{{ $n }}</dd>
                            <dt class="text-xs text-slate-600">{{ $label }}</dt>
                        </div>
                    @endif
                @endforeach
            </dl>
        </div>
    </div>
</section>
