{{-- Course PDFs: syllabus / notes / materials the admin attached, shown as downloads. Rendered only
     on a course page and only when the course actually has documents. --}}
@if ($course->documents->isNotEmpty())
    <section id="downloads" class="scroll-mt-20 py-12 sm:py-16">
        <div class="container-page">
            <x-public.section-heading center eyebrow="Materials" title="Course PDFs" highlight="PDFs" />
            <div class="mx-auto mt-10 grid max-w-2xl gap-3" data-reveal>
                @foreach ($course->documents as $doc)
                    <a href="{{ asset($doc->path) }}" target="_blank" rel="noopener"
                       class="group flex items-center gap-4 rounded-2xl border border-line bg-white px-5 py-4 shadow-card transition hover:border-brand-300 hover:shadow-pop">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-100"><x-icon name="download" class="size-5" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-bold text-navy-900">{{ $doc->label() }}</span>
                            <span class="text-xs font-medium text-slate-500">PDF @if ($doc->size)&middot; {{ number_format($doc->size / 1048576, 2) }} MB @endif</span>
                        </span>
                        <span class="shrink-0 text-sm font-semibold text-brand-700 group-hover:underline">Download</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif
