@extends('layouts.app')
@section('title', 'Checkout: '.$course->title)

@section('content')
@php
    $freeLimit = (int) \App\Models\Setting::get('quiz.free_user_attempts_per_quiz', 3);
    $benefits = collect($course->benefits ?? [])->filter()->values();
@endphp
<div class="container-page py-10">
    <h1 class="text-2xl font-bold sm:text-3xl">Checkout</h1>
    <p class="mt-1 text-sm text-slate-600">Complete your enrolment in a few steps.</p>

    <div class="mt-8 grid gap-8 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-card title="Your course">
                <h2 class="text-lg font-semibold text-navy-900">{{ $course->title }}</h2>
                @if ($course->subtitle)<p class="mt-1 text-sm text-slate-600">{{ $course->subtitle }}</p>@endif
            </x-card>

            <x-card title="Free vs Premium">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 p-4">
                        <x-badge variant="free" />
                        <ul class="mt-3 space-y-2 text-sm text-slate-700">
                            <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-slate-400" /> Preview lessons</li>
                            <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-slate-400" /> Free quizzes (up to {{ $freeLimit }} attempts each)</li>
                            <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-slate-400" /> Score and pass/fail result</li>
                            <li class="flex gap-2 text-slate-400"><x-icon name="lock" class="mt-0.5 size-4 shrink-0" /> No answer review or explanations</li>
                        </ul>
                    </div>
                    <div class="rounded-xl border-2 border-brand-600 bg-brand-50/50 p-4">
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

            <form method="POST" action="{{ route('checkout.store', $course) }}" class="space-y-6">
                @csrf
                @if ($quote->isFree())
                    <x-alert type="success">Your coupon covers the full price. Confirm to activate premium access.</x-alert>
                    <x-button type="submit" size="lg">Activate premium access</x-button>
                @else
                    <x-card title="Payment method">
                        <x-payment.gateway-picker :gateways="$gateways" />
                    </x-card>
                    @if (count($gateways))
                        <x-button type="submit" size="lg" block>Pay {{ \App\Support\Money::format($quote->total) }}</x-button>
                        <p class="text-xs text-slate-500">By continuing you agree to the <a href="{{ route('terms') }}" class="underline">Terms</a> and <a href="{{ route('refund-policy') }}" class="underline">Refund policy</a>. Premium access starts only after payment is verified.</p>
                    @endif
                @endif
            </form>
        </div>

        <aside class="space-y-6">
            <x-card title="Order summary">
                <dl class="space-y-2 text-sm">
                    @if ($discountActive)
                        <div class="flex justify-between text-slate-500"><dt>Regular price</dt><dd class="line-through">{{ \App\Support\Money::format($course->price) }}</dd></div>
                        <div class="flex justify-between"><dt>Offer price ({{ $discountPercent }}% off)</dt><dd>{{ \App\Support\Money::format($quote->subtotal) }}</dd></div>
                    @else
                        <div class="flex justify-between"><dt>Price</dt><dd>{{ \App\Support\Money::format($quote->subtotal) }}</dd></div>
                    @endif
                    @if ($quote->coupon)
                        <div class="flex justify-between text-emerald-700"><dt>Coupon {{ $quote->coupon->code }}</dt><dd>- {{ \App\Support\Money::format($quote->discount) }}</dd></div>
                    @endif
                    <div class="flex justify-between border-t border-slate-200 pt-3 text-base font-bold text-navy-900"><dt>Total</dt><dd>{{ \App\Support\Money::format($quote->total) }}</dd></div>
                </dl>
            </x-card>

            <x-card title="Coupon">
                @if ($quote->coupon)
                    <form method="POST" action="{{ route('checkout.coupon', $course) }}" class="flex items-center justify-between gap-3 text-sm">
                        @csrf
                        <input type="hidden" name="remove" value="1">
                        <span><strong>{{ $quote->coupon->code }}</strong> applied</span>
                        <x-button type="submit" variant="ghost" size="sm">Remove</x-button>
                    </form>
                @else
                    <form method="POST" action="{{ route('checkout.coupon', $course) }}" class="space-y-2">
                        @csrf
                        <x-input name="code" label="Have a coupon?" autocomplete="off" maxlength="40" />
                        <x-button type="submit" variant="outline" size="sm">Apply</x-button>
                    </form>
                @endif
            </x-card>
        </aside>
    </div>
</div>
@endsection
