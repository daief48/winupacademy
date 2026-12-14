@extends('layouts.app')
@section('title', 'Enroll · '.$course->title)
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) ($course->subtitle ?: $course->description)), 150))

@section('content')
<div class="container-page py-8 sm:py-12">
    <nav aria-label="Breadcrumb" class="mb-4 text-sm text-slate-600">
        <a href="{{ route('courses.index') }}" class="font-medium text-brand-700 hover:underline">Courses</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('courses.show', $course) }}" class="font-medium text-brand-700 hover:underline">{{ $course->title }}</a>
        <span aria-hidden="true">/</span> <span class="text-slate-700">Enroll</span>
    </nav>

    <div class="mx-auto grid max-w-3xl gap-6 lg:grid-cols-5">
        <div class="lg:col-span-3">
            <x-card class="!rounded-3xl shadow-lift">
                <h1 class="text-2xl font-extrabold sm:text-3xl">Enroll in this course</h1>
                <p class="mt-1 text-sm text-slate-600">{{ $course->title }}</p>
                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1">
                    <p class="text-3xl font-extrabold text-slate-900">৳{{ rtrim(rtrim(number_format((float) $price, 2), '0'), '.') }}</p>
                    @if ($course->duration_label)
                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                            <x-icon name="clock" class="size-3.5" /> {{ $course->duration_label }}
                        </span>
                    @endif
                </div>

                @if ($methods === [])
                    <x-alert type="warning" class="mt-5">Online payment is not set up yet. Please contact support to enroll in this course.</x-alert>
                @else
                    <form method="POST" action="{{ route('courses.enroll.store', $course) }}" class="mt-6 space-y-5" x-data="{ busy: false }" x-on:submit="busy = true">
                        @csrf

                        <div class="space-y-4">
                            <h2 class="text-sm font-bold text-navy-900">Your details</h2>
                            <p class="-mt-2 text-xs text-slate-500">No account needed. We use these to confirm your enrollment and send your receipt.</p>
                            <x-input name="name" label="Full name" required autocomplete="name" />
                            <x-input name="phone" label="Phone number" type="tel" required autocomplete="tel" hint="e.g. 01712345678 — also used to track your order" />
                            <x-input name="email" label="Email address" type="email" required autocomplete="email" />
                        </div>

                        <hr class="border-line">

                        <div class="space-y-3"
                             x-data="{
                                 code: @js(old('coupon_code', '')),
                                 appliedCode: @js(old('coupon_code', '')),
                                 base: {{ (float) $price }},
                                 discount: 0,
                                 total: {{ (float) $price }},
                                 loading: false,
                                 error: '',
                                 money(v) { return '৳' + Number(v).toLocaleString('en-US', { maximumFractionDigits: 2 }); },
                                 async apply() {
                                     this.error = '';
                                     if (! this.code.trim()) { this.clear(); return; }
                                     this.loading = true;
                                     try {
                                         const res = await fetch(@js(route('courses.coupon', $course)), {
                                             method: 'POST',
                                             headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) },
                                             body: JSON.stringify({ coupon_code: this.code }),
                                         });
                                         const data = await res.json();
                                         if (! res.ok || ! data.ok) { this.error = data.message || 'This coupon code is not valid.'; this.clear(); return; }
                                         this.appliedCode = data.code || '';
                                         this.discount = Number(data.discount);
                                         this.total = Number(data.total);
                                     } catch (e) {
                                         this.error = 'Could not check the coupon. Please try again.';
                                         this.clear();
                                     } finally {
                                         this.loading = false;
                                     }
                                 },
                                 clear() { this.appliedCode = ''; this.discount = 0; this.total = this.base; },
                             }"
                             x-init="if (appliedCode) apply()"
                             x-on:coupon-pick.window="code = $event.detail.code; apply(); $el.scrollIntoView({ behavior: 'smooth', block: 'center' })">
                            <h2 class="text-sm font-bold text-navy-900">Have a coupon?</h2>
                            <div class="flex gap-2">
                                <input type="text" x-model="code" x-on:keydown.enter.prevent="apply()" placeholder="Coupon code" autocomplete="off"
                                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase placeholder:normal-case focus:border-brand-500 focus:ring-2 focus:ring-brand-600/20">
                                <button type="button" x-on:click="apply()" x-bind:disabled="loading"
                                        class="shrink-0 rounded-xl border border-brand-600 px-4 py-2 text-sm font-semibold text-brand-700 hover:bg-brand-50 disabled:opacity-60">
                                    <span x-show="! loading">Apply</span><span x-show="loading">…</span>
                                </button>
                            </div>
                            <input type="hidden" name="coupon_code" x-bind:value="appliedCode">
                            <x-error for="coupon_code" />
                            <p x-show="error" x-text="error" class="text-sm font-medium text-red-600" x-cloak></p>

                            <div class="rounded-xl bg-slate-50 p-3 text-sm" x-show="appliedCode" x-cloak>
                                <div class="flex items-center justify-between text-slate-600">
                                    <span>Subtotal</span><span x-text="money(base)"></span>
                                </div>
                                <div class="mt-1 flex items-center justify-between text-emerald-700">
                                    <span>Coupon <span class="font-semibold" x-text="appliedCode"></span></span>
                                    <span>−<span x-text="money(discount)"></span></span>
                                </div>
                                <div class="mt-2 flex items-center justify-between border-t border-slate-200 pt-2 text-base font-extrabold text-slate-900">
                                    <span>Total payable</span><span x-text="money(total)"></span>
                                </div>
                            </div>
                        </div>

                        <hr class="border-line">

                        <div class="space-y-3">
                            <h2 class="text-sm font-bold text-navy-900">Payment</h2>
                            @if ($instructions)
                                <p class="rounded-xl bg-slate-50 p-3 text-sm text-slate-700">{{ $instructions }}</p>
                            @endif

                            <fieldset class="space-y-2">
                                <x-label>Payment method <span class="text-red-600">*</span></x-label>
                                @foreach ($methods as $key => $m)
                                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-slate-300 p-3 hover:border-brand-500 has-[:checked]:border-brand-600 has-[:checked]:ring-2 has-[:checked]:ring-brand-600/20">
                                        <span class="flex items-center gap-3">
                                            <input type="radio" name="method" value="{{ $key }}" @checked(old('method') === $key || (! old('method') && $loop->first)) required class="text-brand-600 focus:ring-brand-600">
                                            <span class="font-semibold text-navy-900">{{ $m['label'] }}</span>
                                        </span>
                                        @if ($m['number'])<span class="text-sm text-slate-600">Send to <strong>{{ $m['number'] }}</strong></span>@endif
                                    </label>
                                @endforeach
                                <x-error for="method" />
                            </fieldset>

                            <x-input name="sender_number" label="Your sender number" type="tel" required hint="The number you paid from, e.g. 01712345678" />
                            <x-input name="trx_id" label="Transaction ID (TrxID)" required hint="From your bKash/Nagad confirmation SMS" />
                        </div>

                        <x-button type="submit" size="lg" block x-bind:disabled="busy">Submit enrollment <x-icon name="arrow-right" class="size-4" /></x-button>
                    </form>
                @endif
            </x-card>
        </div>

        <aside class="lg:col-span-2 space-y-6">
            <x-card class="!rounded-3xl">
                <h2 class="text-sm font-bold text-navy-900">How it works</h2>
                <ol class="mt-3 space-y-3 text-sm text-slate-600">
                    <li><strong>1.</strong> Send the money using bKash/Nagad to the number shown.</li>
                    <li><strong>2.</strong> Submit your TrxID and sender number here.</li>
                    <li><strong>3.</strong> You get a tracking number right away.</li>
                    <li><strong>4.</strong> We verify your payment and confirm your enrollment.</li>
                </ol>
            </x-card>
            @if ($coupons->isNotEmpty())
                @php $money = fn ($n) => '৳'.rtrim(rtrim(number_format((float) $n, 2), '0'), '.'); @endphp
                <x-card class="!rounded-3xl">
                    <h2 class="text-sm font-bold text-navy-900">Available coupons</h2>
                    <p class="mt-1 text-xs text-slate-500">Tap a coupon to apply it to your order.</p>
                    <ul class="mt-3 space-y-2">
                        @foreach ($coupons as $c)
                            @php
                                $off = $c->type === \App\Enums\CouponType::Percent
                                    ? rtrim(rtrim(number_format((float) $c->value, 2), '0'), '.').'% off'
                                    : $money($c->value).' off';
                                $notes = [];
                                if ($c->type === \App\Enums\CouponType::Percent && $c->max_discount) { $notes[] = 'up to '.$money($c->max_discount); }
                                if ($c->min_amount) { $notes[] = 'on orders over '.$money($c->min_amount); }
                                if ($c->expires_at) { $notes[] = 'till '.$c->expires_at->format('d M Y'); }
                            @endphp
                            <li>
                                <button type="button"
                                        onclick='window.dispatchEvent(new CustomEvent("coupon-pick", { detail: { code: @js($c->code) } }))'
                                        class="group flex w-full items-center justify-between gap-3 rounded-xl border border-dashed border-brand-300 bg-brand-50/60 px-3 py-2 text-left transition hover:border-brand-500 hover:bg-brand-50">
                                    <span class="min-w-0">
                                        <span class="block font-mono text-sm font-bold tracking-wide text-brand-700">{{ $c->code }}</span>
                                        <span class="block text-xs text-slate-600">{{ $off }}@if ($notes) · {{ implode(' · ', $notes) }}@endif</span>
                                    </span>
                                    <span class="shrink-0 rounded-lg bg-white px-2.5 py-1 text-xs font-semibold text-brand-700 ring-1 ring-brand-200 transition group-hover:bg-brand-600 group-hover:text-white">Apply</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </x-card>
            @endif
            <x-card class="!rounded-3xl">
                <h2 class="text-sm font-bold text-navy-900">Already enrolled?</h2>
                <p class="mt-2 text-sm text-slate-600">Check your payment status and download your receipt with your phone and tracking number.</p>
                <x-button :href="route('courses.tracking')" variant="outline" size="sm" class="mt-3">Track your order</x-button>
            </x-card>
        </aside>
    </div>
</div>
@endsection
