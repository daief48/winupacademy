@php
    $hours = intdiv($totalMinutes, 60);
    $mins = $totalMinutes % 60;
    $curriculumSub = $moduleCount.' modules, '.$lessonCount.' lessons'.($totalMinutes ? ', about '.($hours ? $hours.' h ' : '').$mins.' min of lessons' : '');
@endphp
<section id="curriculum" class="scroll-mt-20 py-16 sm:py-24">
    <div class="container-page grid grid-cols-1 gap-10 lg:grid-cols-12">
        <div class="lg:sticky lg:top-28 lg:col-span-4 lg:self-start">
            <x-public.section-heading eyebrow="Curriculum" bn="কোর্স সিলেবাস" title="What is inside the course" highlight="inside" :subtitle="$curriculumSub" />
            @if ($previewCount)
                <p class="mt-5 flex flex-wrap items-center gap-2 text-sm text-slate-600"><x-badge type="free">Preview</x-badge> {{ $previewCount }} lesson{{ $previewCount === 1 ? '' : 's' }} can be opened before you enrol.</p>
            @endif
        </div>
        <div class="relative lg:col-span-8" data-timeline>
            <div class="timeline-rail" aria-hidden="true"><div class="timeline-fill"></div></div>
            <div class="space-y-4">
                @forelse ($course->modules as $m => $module)
                    <div class="relative pl-14">
                        <span class="absolute top-4 left-0 grid size-10 place-items-center rounded-full bg-white text-sm font-extrabold text-brand-700 shadow-card ring-2 ring-brand-200" aria-hidden="true">{{ $m + 1 }}</span>
                        <details class="winup-acc overflow-hidden rounded-2xl border border-line bg-white shadow-card transition open:shadow-lift" @if ($m === 0) open @endif data-reveal>
                            <summary class="flex items-center justify-between gap-4 px-5 py-4">
                                <span>
                                    <span class="block text-xs font-bold tracking-wide text-brand-700 uppercase">Module {{ $m + 1 }}</span>
                                    <span class="block text-base font-bold text-navy-900 sm:text-lg">{{ $module->title }}</span>
                                </span>
                                <span class="flex shrink-0 items-center gap-3 text-xs font-medium text-slate-600">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1">{{ $module->lessons->count() }} lessons</span>
                                    <svg class="winup-chevron size-5 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                                </span>
                            </summary>
                            <ul class="divide-y divide-slate-100 border-t border-line">
                                @if (filled($module->description))<li class="px-5 py-3 text-sm text-slate-600">{{ $module->description }}</li>@endif
                                @foreach ($module->lessons as $lesson)
                                    @php $open = $lesson->is_preview || $owns; @endphp
                                    <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                                        <span class="flex min-w-0 items-center gap-3">
                                            <x-icon :name="$open ? 'book' : 'lock'" class="size-4 shrink-0 {{ $open ? 'text-brand-600' : 'text-slate-500' }}" />
                                            @if ($open)
                                                <a href="{{ route('lessons.show', [$course, $lesson]) }}" class="truncate font-semibold text-brand-700 hover:underline">{{ $lesson->title }}</a>
                                            @else
                                                <span class="truncate text-slate-700">{{ $lesson->title }}<span class="sr-only"> (locked)</span></span>
                                            @endif
                                        </span>
                                        <span class="flex shrink-0 items-center gap-2">
                                            @if ($lesson->is_preview)<x-badge type="free">Preview</x-badge>@endif
                                            @if ($lesson->duration_minutes)<span class="text-xs text-slate-600">{{ $lesson->duration_minutes }} min</span>@endif
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    </div>
                @empty
                    <p class="rounded-2xl bg-white p-6 text-slate-600 ring-1 ring-slate-100">The curriculum will be published soon.</p>
                @endforelse
            </div>
        </div>
    </div>
</section>
