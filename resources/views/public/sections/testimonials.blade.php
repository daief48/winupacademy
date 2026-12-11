@if ($testimonials->isNotEmpty())
    <section class="bg-white py-14 sm:py-20">
        <div class="container-page">
            <x-public.section-heading eyebrow="Testimonials" bn="শিক্ষার্থীদের মতামত" title="What learners say" />
            <ul class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($testimonials as $i => $t)
                    <li class="flex flex-col rounded-2xl bg-slate-50 p-6 ring-1 ring-slate-100" data-reveal style="--reveal-delay: {{ min($i, 5) * 70 }}ms">
                        @if ($t->is_sample)<x-badge type="warning" class="mb-3 self-start">Sample testimonial (not a real review)</x-badge>@endif
                        @if ($t->rating)
                            <p class="flex gap-0.5 text-gold-500" role="img" aria-label="{{ $t->rating }} out of 5 stars">
                                @for ($s = 1; $s <= 5; $s++)<x-icon name="star" class="size-4 {{ $s <= $t->rating ? 'fill-current' : 'text-slate-300' }}" />@endfor
                            </p>
                        @endif
                        <blockquote class="mt-3 flex-1 text-slate-700">&ldquo;{{ $t->quote }}&rdquo;</blockquote>
                        <div class="mt-4 flex items-center gap-3">
                            <span class="grid size-10 place-items-center overflow-hidden rounded-full bg-brand-100 font-bold text-brand-700">
                                @if ($t->avatar)<img src="{{ asset($t->avatar) }}" alt="" class="size-10 object-cover" loading="lazy">@else{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($t->name, 0, 1)) }}@endif
                            </span>
                            <span><span class="block text-sm font-semibold text-navy-900">{{ $t->name }}</span>@if ($t->role)<span class="block text-xs text-slate-500">{{ $t->role }}</span>@endif</span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
