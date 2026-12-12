@extends('layouts.app')
@section('title', 'Sandbox payment')

@section('content')
<div class="container-page py-10 sm:py-14">
    <div class="mx-auto max-w-md space-y-5">
        <x-payment.steps :current="2" :review-url="route('checkout.show', $order->course)" />
        <section class="rounded-3xl border border-amber-300 bg-white p-6 shadow-card">
            <x-badge variant="warning">Sandbox: no real money</x-badge>
            <h1 class="mt-3 text-2xl font-extrabold text-navy-900">Simulated payment</h1>
            <p class="mt-2 text-slate-600">Order {{ $order->order_number }}: <strong class="text-navy-900">{{ \App\Support\Money::format($payment->amount) }}</strong> for {{ $order->course->title }}.</p>
            <form method="POST" action="{{ route('payment.sandbox.complete', $payment) }}" class="mt-6 grid gap-3" x-data="{ busy: false }" x-on:submit="busy = true" x-on:pageshow.window="busy = false">
                @csrf
                <button name="outcome" value="success" x-bind:class="busy && 'pointer-events-none opacity-60'" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-emerald-700 px-5 py-3 text-base font-semibold text-white shadow-sm transition hover:bg-emerald-800 active:scale-[0.98]"><x-icon name="check" class="size-5" /> Simulate success</button>
                <button name="outcome" value="fail" x-bind:class="busy && 'pointer-events-none opacity-60'" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-red-700 px-5 py-3 text-base font-semibold text-white shadow-sm transition hover:bg-red-800 active:scale-[0.98]"><x-icon name="x" class="size-5" /> Simulate failure</button>
                <button name="outcome" value="cancel" x-bind:class="busy && 'pointer-events-none opacity-60'" class="inline-flex min-h-12 items-center justify-center rounded-full border border-slate-300 bg-white px-5 py-3 text-base font-semibold text-slate-700 transition hover:bg-slate-50 active:scale-[0.98]">Cancel</button>
            </form>
            <p class="mt-4 text-center text-sm text-slate-600" x-show="busy" x-cloak role="status">Processing...</p>
        </section>
    </div>
</div>
@endsection
