<section id="pricing" class="scroll-mt-20 py-14 sm:py-20">
    <div class="container-page">
        <x-public.section-heading center eyebrow="Pricing" bn="কোর্স ফি" title="Start learning today" />
        <div class="mx-auto mt-10 max-w-lg" data-reveal>
            <div class="overflow-hidden rounded-3xl bg-white shadow-pop ring-1 ring-brand-100">
                <div class="bg-gradient-to-br from-brand-600 to-navy-800 px-6 py-5 text-white">
                    <p class="text-sm font-medium text-brand-100">{{ $course->title }}</p>
                    @if ($owns)
                        <p class="mt-2 text-2xl font-extrabold">You have access</p>
                    @else
                        <p class="mt-2 flex flex-wrap items-baseline gap-3">
                            <span class="text-4xl font-extrabold">{{ \App\Support\Money::format($currentPrice) }}</span>
                            @if ($discountActive)
                                <span class="text-lg text-brand-100 line-through">{{ \App\Support\Money::format($course->price) }}</span>
                                <span class="rounded-full bg-gold-500 px-2.5 py-0.5 text-xs font-bold text-navy-950">{{ $discountPercent }}% off</span>
                            @endif
                        </p>
                        @if ($discountActive && $course->discount_ends_at)
                            <p class="mt-1 text-sm text-brand-100">Offer ends {{ $course->discount_ends_at->format('j F Y') }}</p>
                        @endif
                        @if ($discountActive && $S('offer.enabled') && filled($S('offer.text')))
                            <p class="mt-1 text-sm font-semibold text-gold-500">{{ $S('offer.text') }}</p>
                        @endif
                    @endif
                </div>
                <div class="p-6">
                    <ul class="space-y-3 text-sm text-slate-700">
                        @foreach (array_filter([
                            $lessonCount ? $lessonCount.' lessons in '.$moduleCount.' modules' : null,
                            $previewCount ? $previewCount.' free preview lesson'.($previewCount === 1 ? '' : 's') : null,
                            $premiumQuizCount ? $premiumQuizCount.' premium quiz'.($premiumQuizCount === 1 ? '' : 'zes') : null,
                            'Answer review, explanations and quiz history',
                        ]) as $line)
                            <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-5 shrink-0 text-brand-600" />{{ $line }}</li>
                        @endforeach
                    </ul>
                    <div class="mt-6">
                        @if ($owns)
                            <x-button :href="route('dashboard.course', $course)" size="lg" block>Go to course</x-button>
                        @else
                            <x-button :href="route('checkout.show', $course)" size="lg" block>Enroll Now</x-button>
                            <p class="mt-3 text-center text-xs text-slate-500">You choose how to pay at checkout. You will be asked to log in or create a free account first.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
