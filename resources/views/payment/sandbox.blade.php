@extends('layouts.app')
@section('title', 'Sandbox payment')

@section('content')
<div class="container-page py-12">
    <x-card class="mx-auto max-w-md">
        <x-badge variant="warning">Sandbox: no real money</x-badge>
        <h1 class="mt-3 text-xl font-bold">Simulated payment</h1>
        <p class="mt-2 text-sm text-slate-600">Order {{ $order->order_number }}: {{ \App\Support\Money::format($payment->amount) }} for {{ $order->course->title }}.</p>
        <form method="POST" action="{{ route('payment.sandbox.complete', $payment) }}" class="mt-6 grid gap-3">
            @csrf
            <button name="outcome" value="success" class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">Simulate success</button>
            <button name="outcome" value="fail" class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700">Simulate failure</button>
            <button name="outcome" value="cancel" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</button>
        </form>
    </x-card>
</div>
@endsection
