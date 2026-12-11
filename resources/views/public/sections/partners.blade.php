@php $partners = collect($S('partners', []))->filter(fn ($p) => ! empty($p['logo'])); @endphp
@if ($partners->isNotEmpty())
    <section class="border-b border-slate-200 bg-white py-8" aria-labelledby="partners-h">
        <div class="container-page">
            <h2 id="partners-h" class="text-center text-xs font-semibold tracking-wider text-slate-500 uppercase">Standards and organisations we reference</h2>
            <ul class="mt-5 flex flex-wrap items-center justify-center gap-x-10 gap-y-5" data-reveal>
                @foreach ($partners as $p)
                    <li><img src="{{ asset($p['logo']) }}" alt="{{ $p['name'] ?? 'Partner' }} logo" loading="lazy" class="h-10 w-auto max-w-[8rem] object-contain opacity-80 grayscale transition hover:opacity-100 hover:grayscale-0 sm:h-12"></li>
                @endforeach
            </ul>
            <p class="mt-4 text-center text-xs text-slate-500">Logos belong to their respective owners. Showing a logo does not imply endorsement.</p>
        </div>
    </section>
@endif
