@php
    $hours = intdiv($totalMinutes, 60);
    $mins = $totalMinutes % 60;
    $curriculumSub = $moduleCount.' modules, '.$lessonCount.' lessons'.($totalMinutes ? ', about '.($hours ? $hours.' h ' : '').$mins.' min of lessons' : '');
@endphp
<section id="curriculum" class="scroll-mt-20 py-14 sm:py-20">
    <div class="container-page grid grid-cols-1 gap-10 lg:grid-cols-12">
        <div class="lg:col-span-4">
            <x-public.section-heading eyebrow="Curriculum" bn="কোর্স সিলেবাস" title="What is inside the course" :subtitle="$curriculumSub" />
            @if ($previewCount)
                <p class="mt-4 flex flex-wrap items-center gap-2 text-sm text-slate-600"><x-badge type="free">Preview</x-badge> {{ $previewCount }} lesson{{ $previewCount === 1 ? '' : 's' }} can be opened before you enrol.</p>
            @endif
        </div>
        <div class="space-y-3 lg:col-span-8">
            @forelse ($course->modules as $m => $module)
                <details class="winup-acc overflow-hidden rounded-xl bg-white shadow-card ring-1 ring-slate-100" @if ($m === 0) open @endif data-reveal>
                    <summary class="flex items-center justify-between gap-4 px-5 py-4">
                        <span>
                            <span class="block text-xs font-semibold text-brand-600">Module {{ $m + 1 }}</span>
                            <span class="block font-semibold text-navy-900">{{ $module->title }}</span>
                        </span>
                        <span class="flex shrink-0 items-center gap-3 text-xs text-slate-500">
                            {{ $module->lessons->count() }} lessons
                            <svg class="winup-chevron size-5 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                        </span>
                    </summary>
                    <ul class="divide-y divide-slate-100 border-t border-slate-100">
                        @if (filled($module->description))<li class="px-5 py-3 text-sm text-slate-600">{{ $module->description }}</li>@endif
                        @foreach ($module->lessons as $lesson)
                            @php $open = $lesson->is_preview || $owns; @endphp
                            <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                                <span class="flex min-w-0 items-center gap-3">
                                    <x-icon :name="$open ? 'book' : 'lock'" class="size-4 shrink-0 {{ $open ? 'text-brand-600' : 'text-slate-400' }}" />
                                    @if ($open)
                                        <a href="{{ route('lessons.show', [$course, $lesson]) }}" class="truncate font-medium text-brand-700 hover:underline">{{ $lesson->title }}</a>
                                    @else
                                        <span class="truncate text-slate-700">{{ $lesson->title }}<span class="sr-only"> (locked)</span></span>
                                    @endif
                                </span>
                                <span class="flex shrink-0 items-center gap-2">
                                    @if ($lesson->is_preview)<x-badge type="free">Preview</x-badge>@endif
                                    @if ($lesson->duration_minutes)<span class="text-xs text-slate-500">{{ $lesson->duration_minutes }} min</span>@endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @empty
                <p class="rounded-xl bg-white p-6 text-slate-600 ring-1 ring-slate-100">The curriculum will be published soon.</p>
            @endforelse
        </div>
    </div>
</section>
