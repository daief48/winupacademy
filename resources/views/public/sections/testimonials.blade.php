@if ($testimonials->isNotEmpty())
    <section id="testimonials" class="relative scroll-mt-20 bg-white py-16 sm:py-24">
        <div class="container-page">
            <x-public.section-heading eyebrow="Testimonials" bn="শিক্ষার্থীদের মতামত" title="What learners say" highlight="learners" />
            <ul class="mt-10 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($testimonials as $i => $t)
                    <li class="relative flex flex-col overflow-hidden rounded-3xl border border-line bg-gradient-to-b from-white to-brand-50/50 p-7 shadow-card transition-shadow duration-300 hover:shadow-lift" data-reveal style="--reveal-delay: {{ min($i, 5) * 70 }}ms">
                        <span class="pointer-events-none absolute -top-2 right-5 font-serif text-9xl leading-none text-brand-600/10" aria-hidden="true">&rdquo;</span>
                        @if ($t->is_sample)<x-badge type="warning" class="mb-3 self-start">Sample testimonial (not a real review)</x-badge>@endif
                        @if ($t->rating)
                            <p class="flex gap-0.5 text-gold-500" role="img" aria-label="{{ $t->rating }} out of 5 stars">
                                @for ($s = 1; $s <= 5; $s++)<x-icon name="star" class="size-4 {{ $s <= $t->rating ? 'fill-current' : 'text-slate-300' }}" />@endfor
                            </p>
                        @endif
                        <blockquote class="relative mt-4 flex-1 text-base leading-relaxed text-navy-900">&ldquo;{{ $t->quote }}&rdquo;</blockquote>
                        <div class="mt-6 flex items-center gap-3 border-t border-line pt-5">
                            <span class="grid size-11 place-items-center overflow-hidden rounded-full bg-gradient-to-br from-accent to-brand-700 font-bold text-white ring-2 ring-white">
                                @if ($t->avatar)<img src="{{ asset($t->avatar) }}" alt="" class="size-11 object-cover" loading="lazy">@else{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($t->name, 0, 1)) }}@endif
                            </span>
                            <span><span class="block text-sm font-bold text-navy-900">{{ $t->name }}</span>@if ($t->role)<span class="block text-xs text-slate-600">{{ $t->role }}</span>@endif</span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
