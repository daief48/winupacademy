{{-- Course detail purchase widget: a compact card (thumbnail, title, batch tag, auto discount %,
     price) with a Buy course CTA. Keeps id="pricing" so the mobile conversion bar can track it. --}}
<section id="pricing" class="scroll-mt-20 py-12 sm:py-16">
    <div class="container-page">
        <x-public.section-heading center eyebrow="Enrol" title="Get this course" highlight="course" />
        <div class="mx-auto mt-10 max-w-md" data-reveal="scale">
            <div class="flex flex-col overflow-hidden rounded-3xl border border-line bg-white shadow-pop">
                <div class="on-dark relative aspect-[16/10] overflow-hidden text-white {{ $course->thumbnail ? 'bg-navy-800' : 'bg-aurora-soft' }}">
                    @if ($course->thumbnail)
                        <img src="{{ asset($course->thumbnail) }}" alt="{{ $course->title }}" class="absolute inset-0 size-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-navy-950/90 via-navy-950/35 to-transparent"></div>
                    @else
                        <x-aurora :blobs="false" :grid="false" />
                        <x-icon-tile name="academic" tone="cyan" class="absolute top-5 left-5" />
                    @endif
                    @if (! $owns && $discountActive)
                        <span class="absolute top-4 right-4 z-10 inline-flex items-center gap-1 rounded-full bg-gold-500 px-3 py-1 text-xs font-extrabold text-navy-950 shadow-glow-amber"><x-icon name="tag" class="size-3.5" />{{ $discountPercent }}% off</span>
                    @endif
                    <div class="absolute inset-x-0 bottom-0 p-5">
                        <h2 class="text-xl font-extrabold text-white">{{ $course->title }}</h2>
                    </div>
                </div>
                <div class="flex flex-col p-6">
                    @if ($batchLabel = $course->batchLabel())
                        <span class="mb-3 inline-flex w-fit items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-bold text-brand-700 ring-1 ring-brand-100"><x-icon name="tag" class="size-3.5" />{{ $batchLabel }}</span>
                    @endif
                    @if ($course->subtitle)<p class="text-slate-600">{{ $course->subtitle }}</p>@endif
                    <p class="mt-2 text-xs font-medium text-slate-600">{{ $moduleCount }} modules &middot; {{ $lessonCount }} lessons @if ($course->duration_label)&middot; {{ $course->duration_label }}@endif</p>
                    <p class="mt-4">
                        @if ($owns)
                            <span class="text-2xl font-extrabold text-navy-900">You have access</span>
                        @else
                            <span class="text-3xl font-extrabold tracking-tight text-navy-900 tabular-nums">{{ \App\Support\Money::format($currentPrice) }}</span>
                            @if ($discountActive)<span class="ml-1 text-sm text-slate-600 line-through">{{ \App\Support\Money::format($course->price) }}</span>@endif
                        @endif
                    </p>
                    <div class="mt-5">
                        @if ($owns)
                            <x-button :href="route('courses.show', $course)" size="lg" block>Go to course</x-button>
                        @else
                            <x-button :href="route('courses.enroll', $course)" variant="amber" size="lg" block>Buy course <x-icon name="arrow-right" class="size-5" /></x-button>
                            <p class="mt-3 text-center text-xs text-slate-600">No account needed — pay with bKash or Nagad and get a tracking number. Refunds under our <a class="font-semibold text-brand-700 underline underline-offset-2" href="{{ route('refund-policy') }}">refund policy</a>.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
