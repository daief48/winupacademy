<section id="free-quiz" class="scroll-mt-20 py-16 sm:py-24">
    <div class="container-page">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <x-public.section-heading eyebrow="Quizzes" title="Try a quiz now" highlight="quiz" subtitle="Free quizzes start right away. Premium quizzes unlock with a one-time purchase." />
            <x-button :href="route('quizzes.index')" variant="outline">All quizzes</x-button>
        </div>
        @if ($homeQuizzes->isEmpty())
            <p class="mt-8 rounded-2xl bg-white p-6 text-slate-600 ring-1 ring-slate-100">Quizzes are coming soon.</p>
        @else
            <ul class="mt-10 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3" role="list">
                @foreach ($homeQuizzes as $i => $quiz)
                    <li data-reveal style="--reveal-delay: {{ min($i, 5) * 60 }}ms">
                        <x-quiz.card :quiz="$quiz" :locked="! $quiz->isFree()" />
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
