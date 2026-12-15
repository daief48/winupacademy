@if (! empty($course->outcomes))
    <section id="outcomes" class="relative scroll-mt-20 bg-white py-12 sm:py-16">
        <div class="bg-grid-light absolute inset-0" aria-hidden="true"></div>
        <div class="container-page relative">
            <x-public.section-heading
                :eyebrow="$S('outcomes.eyebrow') ?: 'What you will learn'"
                :title="$S('outcomes.title') ?: 'Skills you will build in this course'"
                :highlight="$S('outcomes.highlight') ?: 'Skills'" />
            {{-- Bento: first outcome is the oversized tile --}}
            <ul class="mt-10 grid auto-rows-fr grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($course->outcomes as $i => $o)
                    @if ($i === 0)
                        <li class="on-dark bg-aurora-soft relative overflow-hidden rounded-3xl p-7 text-white shadow-lift sm:col-span-2 lg:row-span-2" data-reveal>
                            <div class="bg-noise absolute inset-0" aria-hidden="true"></div>
                            <div class="relative flex h-full flex-col justify-between gap-8">
                                <x-icon-tile name="academic" tone="cyan" size="lg" />
                                <div>
                                    <p class="text-xs font-bold tracking-widest text-sky-glow uppercase">Core outcome</p>
                                    <p class="mt-2 text-2xl leading-snug font-extrabold text-white sm:text-3xl">{{ $o }}</p>
                                </div>
                            </div>
                        </li>
                    @else
                        <li class="lift spotlight flex flex-col gap-4 rounded-3xl {{ $loop->last && (count($course->outcomes) - 1) % 2 === 1 ? 'lg:col-span-2' : '' }} border border-line bg-white p-6 shadow-card" data-reveal style="--reveal-delay: {{ min($i, 6) * 60 }}ms">
                            <x-icon-tile name="check" tone="{{ $i % 3 === 1 ? 'brand' : ($i % 3 === 2 ? 'soft' : 'cyan') }}" />
                            <p class="font-semibold text-navy-900">{{ $o }}</p>
                        </li>
                    @endif
                @endforeach
            </ul>
        </div>
    </section>
@endif
