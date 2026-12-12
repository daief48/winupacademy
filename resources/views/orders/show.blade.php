@extends('layouts.app')
@section('title', 'Order '.$order->order_number)

@section('content')
@php
    use App\Enums\OrderStatus as S;
    $status = $order->status;
    $latest = $payments->first();
    $variant = match ($status) { S::Paid => 'success', S::Review => 'warning', S::Pending => 'info', default => 'danger' };
    $stepNow = in_array($status, [S::Paid, S::Review, S::Refunded], true) ? 3 : 2;
@endphp
<div class="container-page py-8 sm:py-12">
    <div class="mx-auto max-w-2xl space-y-6">
        <x-payment.steps :current="$stepNow" :complete="$status === S::Paid" :review-url="route('checkout.show', $order->course)" />

        <div>
            <h1 class="text-2xl font-extrabold text-navy-900 sm:text-3xl">Order {{ $order->order_number }}</h1>
            <p class="mt-1 text-slate-600">{{ $order->course->title }} &middot; placed {{ $order->created_at->format('d M Y, h:i A') }}</p>
        </div>

        @if ($status === S::Paid)
            <x-payment.status-hero state="paid" title="Payment confirmed">Premium access is active for this course.</x-payment.status-hero>
        @elseif ($status === S::Review)
            <x-payment.status-hero state="review" title="Payment under review">We are verifying your payment. This can take some time for manual payments. Premium access starts as soon as it is approved.</x-payment.status-hero>
        @elseif ($status === S::Cancelled)
            <x-payment.status-hero state="cancelled" title="Order cancelled">No payment was taken for this order.</x-payment.status-hero>
        @elseif ($status === S::Refunded)
            <x-payment.status-hero state="refunded" title="Order refunded">This order has been refunded.</x-payment.status-hero>
        @elseif ($status === S::Failed || ($latest && in_array($latest->status->value, ['failed', 'cancelled'])))
            <x-payment.status-hero state="failed" title="Payment was not completed">{{ $latest?->status->value === 'cancelled' ? 'The payment was cancelled.' : 'The payment did not go through.' }} You can try again below.</x-payment.status-hero>
        @else
            <x-payment.status-hero state="pending" title="Waiting for payment">Choose a method below to pay for this order.</x-payment.status-hero>
        @endif

        @if ($status === S::Paid)
            <div class="flex flex-wrap gap-3">
                <x-button :href="route('dashboard.course', $order->course)" variant="amber" size="lg">Start learning <x-icon name="arrow-right" class="size-5" /></x-button>
                <x-button :href="route('orders.receipt', $order)" variant="outline" size="lg">View receipt</x-button>
            </div>
        @elseif ($status === S::Review)
            <div class="flex flex-wrap gap-3">
                <x-button :href="route('dashboard')" variant="outline">Go to my dashboard</x-button>
            </div>
        @endif

        <x-card title="Summary" class="rounded-3xl">
            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between"><dt>Subtotal</dt><dd class="tabular-nums">{{ \App\Support\Money::format($order->subtotal) }}</dd></div>
                @if ((float) $order->discount > 0)
                    <div class="flex justify-between font-medium text-emerald-800"><dt>Discount {{ $order->coupon_code }}</dt><dd class="tabular-nums">- {{ \App\Support\Money::format($order->discount) }}</dd></div>
                @endif
                <div class="flex justify-between border-t border-line pt-3 text-base font-bold text-navy-900"><dt>Total</dt><dd class="tabular-nums">{{ \App\Support\Money::format($order->total) }}</dd></div>
                <div class="flex items-center justify-between"><dt>Status</dt><dd><x-badge :variant="$variant">{{ $status->label() }}</x-badge></dd></div>
            </dl>
            @if ($latest)
                <p class="mt-3 text-sm text-slate-600">Method: {{ $latest->gateway->label() }}@if ($latest->transaction_id && str_starts_with($latest->gateway->value, 'manual')) &middot; TrxID <span class="font-mono">{{ $latest->transaction_id }}</span>@endif</p>
            @endif
        </x-card>

        @if (! empty($expired))
            <x-card title="This order has expired" class="rounded-3xl">
                <p class="text-slate-600">{{ \App\Services\Payments\CheckoutService::EXPIRED_MESSAGE }}</p>
                <div class="mt-3"><x-button :href="route('checkout.show', $order->course)">Start a new order</x-button></div>
            </x-card>
        @endif

        @if (count($gateways))
            <x-card title="Pay for this order" class="rounded-3xl">
                <form method="POST" action="{{ route('orders.pay', $order) }}" class="space-y-4" x-data="{ busy: false }" x-on:submit="busy = true" x-on:pageshow.window="busy = false">
                    @csrf
                    <x-payment.gateway-picker :gateways="$gateways" />
                    <x-button type="submit" variant="amber" size="lg" block x-bind:disabled="busy">
                        <span x-show="! busy">Pay {{ \App\Support\Money::format($order->total) }}</span><span x-show="busy" x-cloak>Processing, please wait...</span>
                    </x-button>
                </form>
            </x-card>
        @endif

        <div class="flex flex-wrap items-center gap-3">
            @if ($status === S::Pending)
                <form method="POST" action="{{ route('orders.cancel', $order) }}" onsubmit="return confirm('Cancel this order?')">
                    @csrf
                    <x-button type="submit" variant="ghost">Cancel order</x-button>
                </form>
            @endif
            @if (in_array($status, [S::Cancelled, S::Failed], true))
                <x-button :href="route('checkout.show', $order->course)" variant="outline">Back to checkout</x-button>
            @endif
            <a href="{{ route('refund-policy') }}" class="ml-auto text-sm font-medium text-slate-600 underline hover:text-brand-700">Refund policy</a>
        </div>
    </div>
</div>
@endsection
