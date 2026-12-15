@if (! empty($course->benefits))
    <section id="benefits" class="on-dark bg-aurora-soft relative scroll-mt-20 overflow-hidden py-12 text-white sm:py-16">
        <x-aurora :blobs="false" />
        <div class="container-page relative">
            <x-public.section-heading dark
                :eyebrow="$S('benefits.eyebrow') ?: 'Benefits'"
                :title="$S('benefits.title') ?: 'Why learn with us'"
                :highlight="$S('benefits.highlight') ?: 'learn'" />
            <ul class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($course->benefits as $i => $b)
                    <li class="glass-dark lift spotlight flex gap-4 rounded-3xl p-6" data-reveal style="--reveal-delay: {{ min($i, 6) * 60 }}ms">
                        <x-icon-tile name="star" tone="{{ $i % 4 === 0 ? 'amber' : 'glass' }}" />
                        <span class="pt-1 font-medium text-slate-100">{{ $b }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
