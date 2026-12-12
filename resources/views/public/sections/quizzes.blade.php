<section id="free-quiz" class="scroll-mt-20 py-16 sm:py-24">
    <div class="container-page">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <x-public.section-heading eyebrow="Free quiz demo" bn="ফ্রি কুইজ" title="Try a practice quiz now" highlight="practice quiz" subtitle="No payment needed. See your score straight away." />
            <x-button :href="route('quizzes.index')" variant="outline">All quizzes</x-button>
        </div>
        @if ($freeQuizzes->isEmpty())
            <p class="mt-8 rounded-2xl bg-white p-6 text-slate-600 ring-1 ring-slate-100">Free quizzes are coming soon.</p>
        @else
            <ul class="mt-10 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($freeQuizzes as $i => $quiz)
                    <li class="flex flex-col rounded-3xl border border-line bg-white p-6 shadow-card transition-shadow duration-300 hover:shadow-lift" data-reveal style="--reveal-delay: {{ min($i, 5) * 60 }}ms">
                        <div class="flex items-center justify-between gap-2"><x-badge type="free" /><span class="text-xs font-medium text-slate-600">{{ $quiz->type->label() }}</span></div>
                        <h3 class="mt-4 text-lg font-extrabold text-navy-900"><a href="{{ route('quizzes.show', $quiz) }}" class="hover:text-brand-700">{{ $quiz->title }}</a></h3>
                        @if ($quiz->description)<p class="mt-2 flex-1 text-sm text-slate-600">{{ \Illuminate\Support\Str::limit($quiz->description, 120) }}</p>@else<span class="flex-1"></span>@endif
                        <p class="mt-5 flex flex-wrap gap-x-4 gap-y-1 text-xs font-medium text-slate-600">
                            <span class="inline-flex items-center gap-1"><x-icon name="question" class="size-4" />{{ $quiz->question_limit ? min($quiz->question_limit, $quiz->active_questions_count) : $quiz->active_questions_count }} questions</span>
                            <span class="inline-flex items-center gap-1"><x-icon name="clock" class="size-4" />{{ $quiz->duration_minutes ? $quiz->duration_minutes.' min' : 'Untimed' }}</span>
                        </p>
                        <form method="POST" action="{{ route('quizzes.start', $quiz) }}" class="mt-5">@csrf
                            <x-button type="submit" block>Start quiz</x-button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
