@extends('layouts.app')
@section('title', 'Checkout: '.$course->title)

@section('content')
@php
    $freeLimit = (int) \App\Models\Setting::get('quiz.free_user_attempts_per_quiz', 3);
    $benefits = collect($course->benefits ?? [])->filter()->values();
    $supportPhone = \App\Models\Setting::get('contact.phone');
@endphp
<div class="container-page py-8 sm:py-12">
    <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-3xl font-extrabold text-navy-900 sm:text-4xl">Checkout</h1>
            <p class="mt-1 text-slate-600">Review your order, choose how to pay, and unlock premium access.</p>
        </div>
        <x-payment.steps :current="1" class="sm:w-96" />
    </div>

    <div class="mt-8 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_24rem] lg:gap-8">
        {{-- Order summary: first on mobile so the price is seen before paying, sticky on desktop (right column). --}}
        <aside class="space-y-5 lg:sticky lg:top-24 lg:order-2" aria-label="Order summary">
            <section class="overflow-hidden rounded-3xl border border-line bg-white shadow-card">
                <div class="flex gap-4 p-5">
                    @if ($course->thumbnail)
                        <img src="{{ asset($course->thumbnail) }}" alt="" class="h-20 w-28 shrink-0 rounded-xl object-cover ring-1 ring-line" width="112" height="80">
                    @else
                        <span class="grid h-20 w-28 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-navy-800 to-brand-700 text-sky-glow" aria-hidden="true"><x-icon name="academic" class="size-9" /></span>
                    @endif
                    <div class="min-w-0">
                        <p class="text-xs font-bold tracking-wide text-brand-700 uppercase">Your course</p>
                        <h2 class="text-base leading-snug font-bold text-navy-900">{{ $course->title }}</h2>
                        @if ($course->subtitle)<p class="mt-0.5 line-clamp-2 text-sm text-slate-600">{{ $course->subtitle }}</p>@endif
                    </div>
                </div>
                <h2 class="sr-only">Order summary</h2>
                <dl class="space-y-2.5 border-t border-line px-5 py-4 text-sm">
                    @if ($discountActive)
                        <div class="flex justify-between text-slate-600"><dt>Regular price</dt><dd class="line-through tabular-nums">{{ \App\Support\Money::format($course->price) }}</dd></div>
                        <div class="flex justify-between"><dt>Offer price <x-badge variant="offer" class="ml-1">{{ $discountPercent }}% off</x-badge></dt><dd class="tabular-nums">{{ \App\Support\Money::format($quote->subtotal) }}</dd></div>
                    @else
                        <div class="flex justify-between"><dt>Price</dt><dd class="tabular-nums">{{ \App\Support\Money::format($quote->subtotal) }}</dd></div>
                    @endif
                    @if ($quote->coupon)
                        <div class="flex justify-between font-medium text-emerald-800"><dt>Coupon {{ $quote->coupon->code }}</dt><dd class="tabular-nums">- {{ \App\Support\Money::format($quote->discount) }}</dd></div>
                    @endif
                </dl>
                <div class="flex items-baseline justify-between border-t border-line bg-slate-50/70 px-5 py-4">
                    <span class="text-base font-bold text-navy-900">Total</span>
                    <span class="text-2xl font-extrabold text-navy-900 tabular-nums">{{ \App\Support\Money::format($quote->total) }}</span>
                </div>
            </section>

            <section class="rounded-3xl border border-line bg-white p-5 shadow-card" aria-labelledby="coupon-h">
                <h2 id="coupon-h" class="text-sm font-bold text-navy-900">Have a coupon?</h2>
                @if ($quote->coupon)
                    <form method="POST" action="{{ route('checkout.coupon', $course) }}" class="mt-3 flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900" x-data="{ busy: false }" x-on:submit="busy = true">
                        @csrf
                        <input type="hidden" name="remove" value="1">
                        <span class="flex items-center gap-2"><x-icon name="check" class="size-5 shrink-0" /><span><strong>{{ $quote->coupon->code }}</strong> applied</span></span>
                        <x-button type="submit" variant="ghost" size="sm" x-bind:disabled="busy">Remove</x-button>
                    </form>
                @else
                    <form method="POST" action="{{ route('checkout.coupon', $course) }}" class="mt-3" x-data="{ busy: false }" x-on:submit="busy = true">
                        @csrf
                        <label for="code" class="sr-only">Coupon code</label>
                        <div class="flex gap-2">
                            <input id="code" name="code" value="{{ old('code') }}" autocomplete="off" maxlength="40" placeholder="Coupon code" @if ($errors->has('code')) aria-invalid="true" aria-describedby="code-error" @endif
                                class="block min-w-0 flex-1 rounded-xl border bg-white px-4 py-2.5 text-base uppercase placeholder:text-slate-500 placeholder:normal-case focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none {{ $errors->has('code') ? 'border-red-500' : 'border-slate-300' }}">
                            <x-button type="submit" variant="outline" x-bind:disabled="busy"><span x-show="! busy">Apply</span><span x-show="busy" x-cloak>Checking...</span></x-button>
                        </div>
                        <x-error for="code" />
                    </form>
                @endif
            </section>
        </aside>

        <div class="space-y-6 lg:order-1">
            <x-card title="Free vs Premium" class="rounded-3xl">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="rounded-2xl border border-line bg-slate-50/60 p-4">
                        <x-badge variant="free" />
                        <ul class="mt-3 space-y-2 text-sm text-slate-700">
                            <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-slate-500" /> Preview lessons</li>
                            <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-slate-500" /> Free quizzes (up to {{ $freeLimit }} attempts each)</li>
                            <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-slate-500" /> Score and pass/fail result</li>
                            <li class="flex gap-2 text-slate-600"><x-icon name="lock" class="mt-0.5 size-4 shrink-0" /> No answer review or explanations</li>
                        </ul>
                    </div>
                    <div class="rounded-2xl border-2 border-brand-600 bg-brand-50/50 p-4">
                        <x-badge variant="premium" />
                        <ul class="mt-3 space-y-2 text-sm text-slate-800">
                            <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-brand-600" /> All lessons and modules</li>
                            <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-brand-600" /> Premium quizzes and mock tests</li>
                            <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-brand-600" /> Full review with explanations</li>
                            <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-brand-600" /> Attempt history and analytics</li>
                            @foreach ($benefits->take(4) as $b)
                                <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-brand-600" /> {{ $b }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </x-card>

            <form method="POST" action="{{ route('checkout.store', $course) }}" class="space-y-6" x-data="{ busy: false, slow: false }" x-on:submit="busy = true; setTimeout(() => slow = true, 5000)" x-on:pageshow.window="busy = false; slow = false">
                @csrf
                @if ($quote->isFree())
                    <x-alert type="success" title="Your coupon covers the full price">Confirm to activate premium access.</x-alert>
                    <x-button type="submit" variant="amber" size="lg" block x-bind:disabled="busy">
                        <span x-show="! busy">Activate premium access</span><span x-show="busy" x-cloak>Activating...</span>
                    </x-button>
                @else
                    <x-card title="Choose a payment method" class="rounded-3xl">
                        <x-payment.gateway-picker :gateways="$gateways" />
                    </x-card>
                    @if (count($gateways))
                        <div class="space-y-3">
                            <x-button type="submit" variant="amber" size="xl" block x-bind:disabled="busy">
                                <x-icon name="lock" class="size-5" />
                                <span x-show="! busy">Pay {{ \App\Support\Money::format($quote->total) }}</span>
                                <span x-show="busy" x-cloak>Processing, please wait...</span>
                            </x-button>
                            <p x-show="slow" x-cloak role="status" class="text-center text-sm font-medium text-amber-900">This is taking a little longer than usual. Please do not close or refresh this page.</p>
                        </div>
                    @endif
                @endif
                <div class="rounded-2xl border border-line bg-white/80 p-4 text-sm text-slate-700">
                    <p class="flex items-start gap-2"><x-icon name="lock" class="mt-0.5 size-4 shrink-0 text-emerald-700" /> <span>Premium access starts only after your payment is verified. We never ask for your card, PIN or OTP on this page.</span></p>
                    <p class="mt-2 text-slate-600">By continuing you agree to the <a href="{{ route('terms') }}" class="font-medium text-brand-700 underline">Terms</a> and the <a href="{{ route('refund-policy') }}" class="font-medium text-brand-700 underline">Refund policy</a>.
                        @if ($supportPhone) Need help? Call <a href="tel:{{ preg_replace('/[^+\d]/', '', $supportPhone) }}" class="font-medium text-brand-700 underline">{{ $supportPhone }}</a>.@endif</p>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
