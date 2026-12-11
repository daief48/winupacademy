<details class="winup-acc overflow-hidden rounded-xl bg-white shadow-card ring-1 ring-slate-100" data-reveal>
    <summary class="flex items-center justify-between gap-4 px-5 py-4 font-semibold text-navy-900">
        <span>{{ $faq->question }}</span>
        <svg class="winup-chevron size-5 shrink-0 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
    </summary>
    <div class="border-t border-slate-100 px-5 py-4 text-slate-700">{!! nl2br(e($faq->answer)) !!}</div>
</details>
