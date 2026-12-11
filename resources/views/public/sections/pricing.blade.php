@php
    try {
        $gateways = collect(app(\App\Services\Payments\GatewayManager::class)->available())
            ->reject(fn ($g) => $g === \App\Enums\PaymentGateway::Sandbox)
            ->map(fn ($g) => $g->label())->values();
    } catch (\Throwable $e) {
        $gateways = collect();
    }
@endphp
<section id="pricing" class="on-dark bg-aurora relative scroll-mt-20 overflow-hidden py-16 sm:py-24">
    <x-aurora />
    <div class="container-page relative">
        <x-public.section-heading dark center eyebrow="Pricing" bn="কোর্স ফি" title="Start learning today" highlight="today" />
        <div class="mx-auto mt-12 max-w-lg" data-reveal="scale">
            <div class="gradient-border-spin relative rounded-[2rem] shadow-pop">
                @if (! $owns && $discountActive)
                    <span class="absolute -top-3 right-6 z-10 inline-flex items-center gap-1 rounded-full bg-gold-500 px-3.5 py-1 text-xs font-extrabold text-navy-950 shadow-glow-amber"><x-icon name="tag" class="size-3.5" />{{ $discountPercent }}% off</span>
                @endif
                <div class="relative overflow-hidden rounded-[calc(2rem-2px)] bg-white">
                    <div class="bg-aurora-soft on-dark relative px-7 py-7 text-white">
                        <div class="bg-noise absolute inset-0" aria-hidden="true"></div>
                        <div class="relative">
                            <p class="text-sm font-semibold text-slate-300">{{ $course->title }}</p>
                            @if ($owns)
                                <p class="mt-2 text-3xl font-extrabold text-white">You have access</p>
                            @else
                                <p class="mt-2 flex flex-wrap items-baseline gap-3">
                                    <span class="text-5xl font-extrabold tracking-tight text-white tabular-nums">{{ \App\Support\Money::format($currentPrice) }}</span>
                                    @if ($discountActive)<span class="text-lg text-slate-400 line-through">{{ \App\Support\Money::format($course->price) }}</span>@endif
                                </p>
                                @if ($discountActive && $course->discount_ends_at)
                                    <p class="mt-1 text-sm text-slate-300">Offer ends {{ $course->discount_ends_at->format('j F Y') }}</p>
                                @endif
                                @if ($discountActive && $S('offer.enabled') && filled($S('offer.text')))
                                    <p class="mt-1 text-sm font-bold text-gold-400">{{ $S('offer.text') }}</p>
                                @endif
                            @endif
                        </div>
                    </div>
                    <div class="p-7">
                        <ul class="space-y-3.5 text-sm text-slate-700">
                            @foreach (array_filter([
                                $lessonCount ? $lessonCount.' lessons in '.$moduleCount.' modules' : null,
                                $previewCount ? $previewCount.' free preview lesson'.($previewCount === 1 ? '' : 's') : null,
                                $premiumQuizCount ? $premiumQuizCount.' premium quiz'.($premiumQuizCount === 1 ? '' : 'zes') : null,
                                'Answer review, explanations and quiz history',
                            ]) as $line)
                                <li class="flex gap-3"><span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-brand-600 text-white"><x-icon name="check" class="size-3.5" /></span>{{ $line }}</li>
                            @endforeach
                        </ul>
                        <div class="mt-7">
                            @if ($owns)
                                <x-button :href="route('dashboard.course', $course)" size="xl" block>Go to course</x-button>
                            @else
                                <x-button :href="route('checkout.show', $course)" variant="amber" size="xl" block>Enroll Now <x-icon name="arrow-right" class="size-5" /></x-button>
                                <p class="mt-4 text-center text-sm text-slate-600">Refunds are handled under our <a class="font-semibold text-brand-700 underline underline-offset-2" href="{{ route('refund-policy') }}">refund policy</a>.</p>
                                @if ($gateways->isNotEmpty())
                                    <ul class="mt-4 flex flex-wrap items-center justify-center gap-2" aria-label="Payment methods">
                                        @foreach ($gateways as $g)<li class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-navy-900 ring-1 ring-slate-200">{{ $g }}</li>@endforeach
                                    </ul>
                                @endif
                                <p class="mt-3 text-center text-xs text-slate-600">You choose how to pay at checkout. You will be asked to log in or create a free account first.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
