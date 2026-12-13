@extends('layouts.app')
@section('title', $gateway->label().' payment')

@section('content')
@php
    $brand = $method === 'bkash' ? 'bKash' : 'Nagad';
    $dot = $method === 'bkash' ? 'bg-pink-500' : 'bg-orange-500';
    $amount = \App\Support\Money::format($order->total);
@endphp
<div class="container-page py-8 sm:py-12">
    <div class="mx-auto max-w-2xl space-y-6">
        <x-payment.steps :current="2" :review-url="route('checkout.show', $order->course)" />

        <div>
            <h1 class="flex items-center gap-3 text-2xl font-extrabold text-navy-900 sm:text-3xl"><span class="size-3 rounded-full {{ $dot }}" aria-hidden="true"></span> Pay with {{ $brand }} (Send Money)</h1>
            <p class="mt-1 text-slate-600">{{ $order->course?->title }} &middot; Order {{ $order->order_number }}</p>
        </div>

        <section class="rounded-3xl border border-line bg-white p-5 shadow-card sm:p-6" aria-labelledby="how-h">
            <h2 id="how-h" class="text-base font-bold text-navy-900">1. Send the money</h2>
            <ol class="mt-4 space-y-4 text-slate-700">
                <li class="flex gap-3">
                    <span class="grid size-7 shrink-0 place-items-center rounded-full bg-brand-50 text-sm font-bold text-brand-700" aria-hidden="true">a</span>
                    <div class="min-w-0 flex-1">Open your {{ $brand }} app and choose <strong>Send Money</strong> to this number:
                        <div class="mt-2 flex flex-wrap items-center gap-2 rounded-2xl border border-line bg-canvas p-3" x-data="{ copied: false, copy() { navigator.clipboard?.writeText(@js($number)).then(() => { this.copied = true; setTimeout(() => this.copied = false, 2500); }); } }">
                            <span class="select-all text-xl font-extrabold tracking-wide text-navy-900 tabular-nums" id="receiving-number">{{ $number }}</span>
                            <button type="button" x-on:click="copy()" class="ml-auto inline-flex min-h-11 items-center gap-2 rounded-full border border-slate-300 bg-white px-4 text-sm font-semibold text-navy-900 transition hover:border-brand-600 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600" aria-describedby="receiving-number">
                                <x-icon name="clipboard" class="size-4" /><span x-text="copied ? 'Copied' : 'Copy number'">Copy number</span>
                            </button>
                            <span class="sr-only" role="status" aria-live="polite" x-text="copied ? 'Number copied' : ''"></span>
                        </div>
                    </div>
                </li>
                <li class="flex gap-3">
                    <span class="grid size-7 shrink-0 place-items-center rounded-full bg-brand-50 text-sm font-bold text-brand-700" aria-hidden="true">b</span>
                    <div>Send exactly <strong class="text-lg text-navy-900 tabular-nums">{{ $amount }}</strong>. A lower amount cannot be approved.</div>
                </li>
                <li class="flex gap-3">
                    <span class="grid size-7 shrink-0 place-items-center rounded-full bg-brand-50 text-sm font-bold text-brand-700" aria-hidden="true">c</span>
                    <div>Find the <strong>TrxID</strong> in the confirmation SMS from {{ $brand }}, then fill in the form below.</div>
                </li>
            </ol>
            @if ($instructions)<p class="mt-4 rounded-xl bg-slate-50 p-3 text-sm text-slate-700">{{ $instructions }}</p>@endif
        </section>

        <section class="rounded-3xl border border-line bg-white p-5 shadow-card sm:p-6" aria-labelledby="confirm-h">
            <h2 id="confirm-h" class="text-base font-bold text-navy-900">2. Confirm your payment</h2>
            <form method="POST" action="{{ route('orders.manual.store', [$order, $method]) }}" class="mt-4 space-y-5" x-data="{ busy: false }" x-on:submit="busy = true" x-on:pageshow.window="busy = false">
                @csrf
                <x-input name="sender_number" label="Number you sent from" type="tel" inputmode="numeric" placeholder="01XXXXXXXXX" maxlength="20" required hint="The {{ $brand }} number you used to send the money." />
                <x-input name="trx_id" label="TrxID" placeholder="e.g. 8N7A6D5EE7" maxlength="30" autocomplete="off" autocapitalize="characters" required hint="8 to 12 letters and digits, from the confirmation SMS." class="font-mono uppercase placeholder:normal-case" />
                <x-button type="submit" variant="amber" size="lg" block x-bind:disabled="busy">
                    <span x-show="! busy">Submit for verification</span><span x-show="busy" x-cloak>Submitting...</span>
                </x-button>
            </form>
            <p class="mt-4 flex items-start gap-2 text-sm text-slate-600"><x-icon name="clock" class="mt-0.5 size-4 shrink-0" /> <span>Premium access is not active until our team verifies the payment. Order {{ $order->order_number }}.</span></p>
        </section>

        <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
            <a href="{{ route('orders.show', $order) }}" class="font-medium text-brand-700 underline">Back to order</a>
            <a href="{{ route('refund-policy') }}" class="font-medium text-slate-600 underline hover:text-brand-700">Refund policy</a>
        </div>
    </div>
</div>
@endsection
