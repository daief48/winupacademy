<section id="free-quiz" class="scroll-mt-20 bg-white py-14 sm:py-20">
    <div class="container-page">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <x-public.section-heading eyebrow="Free quiz demo" bn="ফ্রি কুইজ" title="Try a practice quiz now" subtitle="No payment needed. See your score straight away." />
            <x-button :href="route('quizzes.index')" variant="outline">All quizzes</x-button>
        </div>
        @if ($freeQuizzes->isEmpty())
            <p class="mt-8 rounded-xl bg-slate-50 p-6 text-slate-600">Free quizzes are coming soon.</p>
        @else
            <ul class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($freeQuizzes as $i => $quiz)
                    <li class="flex flex-col rounded-2xl bg-slate-50 p-6 ring-1 ring-slate-100 transition hover:shadow-card" data-reveal style="--reveal-delay: {{ min($i, 5) * 60 }}ms">
                        <div class="flex items-center justify-between gap-2"><x-badge type="free" /><span class="text-xs text-slate-500">{{ $quiz->type->label() }}</span></div>
                        <h3 class="mt-3 text-lg font-bold text-navy-900"><a href="{{ route('quizzes.show', $quiz) }}" class="hover:text-brand-700">{{ $quiz->title }}</a></h3>
                        @if ($quiz->description)<p class="mt-2 flex-1 text-sm text-slate-600">{{ \Illuminate\Support\Str::limit($quiz->description, 120) }}</p>@else<span class="flex-1"></span>@endif
                        <p class="mt-4 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600">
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
