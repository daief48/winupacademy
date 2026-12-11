@if (! empty($course->benefits))
    <section class="bg-navy-900 py-14 text-white sm:py-20">
        <div class="container-page">
            <div class="max-w-2xl" data-reveal>
                <p class="text-sm font-semibold tracking-wide text-accent uppercase">Benefits <span lang="bn" class="ml-1 normal-case">&middot; সুবিধাসমূহ</span></p>
                <h2 class="mt-2 text-2xl font-bold text-white sm:text-3xl">Why learn with us</h2>
            </div>
            <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($course->benefits as $i => $b)
                    <li class="flex gap-3 rounded-xl bg-white/5 p-5 ring-1 ring-white/10" data-reveal style="--reveal-delay: {{ min($i, 6) * 60 }}ms">
                        <x-icon name="star" class="mt-0.5 size-5 shrink-0 text-gold-500" />
                        <span class="text-navy-50">{{ $b }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
