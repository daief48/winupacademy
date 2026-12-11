@if (! empty($course->outcomes))
    <section class="bg-white py-14 sm:py-20">
        <div class="container-page">
            <x-public.section-heading eyebrow="What you will learn" bn="যা শিখবেন" title="Skills you will build in this course" />
            <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($course->outcomes as $i => $o)
                    <li class="flex gap-3 rounded-xl bg-slate-50 p-4 ring-1 ring-slate-100" data-reveal style="--reveal-delay: {{ min($i, 6) * 60 }}ms">
                        <span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full bg-brand-600 text-white"><x-icon name="check" class="size-4" /></span>
                        <span class="text-slate-700">{{ $o }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
