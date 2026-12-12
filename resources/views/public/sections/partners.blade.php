@php
    $partners = collect($S('partners', []))->filter(fn ($p) => ! empty($p['logo']))->values();
    $stats = array_values(array_filter([
        ['value' => $S('stats.students'), 'label' => 'Students', 'bn' => 'শিক্ষার্থী'],
        ['value' => $S('stats.graduates'), 'label' => 'Graduates', 'bn' => 'গ্র্যাজুয়েট'],
        ['value' => $S('stats.years'), 'label' => 'Years of experience', 'bn' => 'বছরের অভিজ্ঞতা'],
    ], fn ($s) => filled($s['value'])));
@endphp
@if ($stats || $partners->isNotEmpty())
    {{-- Proof strip directly under the hero: real numbers + organisations referenced --}}
    <section id="partners" class="relative z-10 scroll-mt-20 pt-10 pb-2 sm:pt-14" aria-label="Proof">
        <div class="container-page">
            @if ($stats)
                <dl class="grid grid-cols-1 gap-3 rounded-3xl border border-line bg-white p-3 shadow-lift sm:grid-cols-{{ count($stats) }}" data-reveal>
                    @foreach ($stats as $s)
                        <div class="rounded-2xl px-5 py-5 text-center {{ ! $loop->first ? 'sm:border-l sm:border-line' : '' }}">
                            <dd class="text-4xl font-extrabold tracking-tight text-navy-900 sm:text-5xl"><x-public.counter :value="$s['value']" class="text-gradient" /></dd>
                            <dt class="mt-1 text-sm font-medium text-slate-600">{{ $s['label'] }} <span lang="bn">&middot; {{ $s['bn'] }}</span></dt>
                        </div>
                    @endforeach
                </dl>
            @endif
            @if ($partners->isNotEmpty())
                <div class="mt-10" aria-labelledby="partners-h">
                    <h2 id="partners-h" class="text-center text-xs font-bold tracking-widest text-slate-600 uppercase">Standards and organisations we reference</h2>
                    <x-public.marquee class="mt-6">
                        @foreach ($partners as $p)
                            <li><img src="{{ asset($p['logo']) }}" alt="{{ $p['name'] ?? 'Partner' }} logo" loading="lazy" height="48" class="h-10 w-auto max-w-[8rem] object-contain opacity-70 grayscale transition hover:opacity-100 hover:grayscale-0 sm:h-12"></li>
                        @endforeach
                    </x-public.marquee>
                    <p class="mt-4 text-center text-xs text-slate-600">Logos belong to their respective owners. Showing a logo does not imply endorsement.</p>
                </div>
            @endif
        </div>
    </section>
@endif
