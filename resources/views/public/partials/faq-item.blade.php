<details class="winup-acc overflow-hidden rounded-2xl border border-line bg-white shadow-card transition open:border-brand-200 open:shadow-lift" data-reveal>
    <summary class="flex items-center justify-between gap-4 px-5 py-4 font-bold text-navy-900 sm:px-6">
        <span>{{ $faq->question }}</span>
        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-700"><svg class="winup-chevron size-5 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg></span>
    </summary>
    <div class="border-t border-line px-5 py-4 leading-relaxed text-slate-700 sm:px-6">{!! nl2br(e($faq->answer)) !!}</div>
</details>
