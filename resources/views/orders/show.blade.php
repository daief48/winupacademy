@extends('layouts.app')
@section('title', 'Order '.$order->order_number)

@section('content')
@php
    use App\Enums\OrderStatus as S;
    $status = $order->status;
    $latest = $payments->first();
    $variant = match ($status) { S::Paid => 'success', S::Review => 'warning', S::Pending => 'info', default => 'danger' };
@endphp
<div class="container-page py-10">
    <div class="mx-auto max-w-2xl space-y-6">
        <div>
            <h1 class="text-2xl font-bold">Order {{ $order->order_number }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ $order->course->title }} &middot; placed {{ $order->created_at->format('d M Y, h:i A') }}</p>
        </div>

        @if ($status === S::Paid)
            <x-alert type="success" title="Payment confirmed">Premium access is active for this course.</x-alert>
        @elseif ($status === S::Review)
            <x-alert type="warning" title="Payment under review">We are verifying your payment. This can take some time for manual payments. Premium access starts as soon as it is approved.</x-alert>
        @elseif ($status === S::Cancelled)
            <x-alert type="info" title="Order cancelled">No payment was taken for this order.</x-alert>
        @elseif ($status === S::Refunded)
            <x-alert type="info" title="Order refunded">This order has been refunded.</x-alert>
        @elseif ($status === S::Failed || ($latest && in_array($latest->status->value, ['failed', 'cancelled'])))
            <x-alert type="error" title="Payment was not completed">{{ $latest?->status->value === 'cancelled' ? 'The payment was cancelled.' : 'The payment did not go through.' }} You can try again below.</x-alert>
        @else
            <x-alert type="info" title="Waiting for payment">Choose a method below to pay for this order.</x-alert>
        @endif

        <x-card title="Summary">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt>Subtotal</dt><dd>{{ \App\Support\Money::format($order->subtotal) }}</dd></div>
                @if ((float) $order->discount > 0)
                    <div class="flex justify-between text-emerald-700"><dt>Discount {{ $order->coupon_code }}</dt><dd>- {{ \App\Support\Money::format($order->discount) }}</dd></div>
                @endif
                <div class="flex justify-between border-t border-slate-200 pt-3 text-base font-bold text-navy-900"><dt>Total</dt><dd>{{ \App\Support\Money::format($order->total) }}</dd></div>
                <div class="flex justify-between"><dt>Status</dt><dd><x-badge :variant="$variant">{{ $status->label() }}</x-badge></dd></div>
            </dl>
            @if ($latest)
                <p class="mt-3 text-xs text-slate-500">Method: {{ $latest->gateway->label() }}@if ($latest->transaction_id && str_starts_with($latest->gateway->value, 'manual')) &middot; TrxID {{ $latest->transaction_id }}@endif</p>
            @endif
        </x-card>

        @if (! empty($expired))
            <x-card title="This order has expired">
                <p class="text-sm text-slate-600">{{ \App\Services\Payments\CheckoutService::EXPIRED_MESSAGE }}</p>
                <div class="mt-3"><x-button :href="route('checkout.show', $order->course)">Start a new order</x-button></div>
            </x-card>
        @endif

        @if (count($gateways))
            <x-card title="Pay for this order">
                <form method="POST" action="{{ route('orders.pay', $order) }}" class="space-y-4">
                    @csrf
                    <x-payment.gateway-picker :gateways="$gateways" />
                    <x-button type="submit" block>Pay {{ \App\Support\Money::format($order->total) }}</x-button>
                </form>
            </x-card>
        @endif

        <div class="flex flex-wrap gap-3">
            @if ($status === S::Paid)
                <x-button :href="route('dashboard.course', $order->course)">Start learning</x-button>
                <x-button :href="route('orders.receipt', $order)" variant="outline">View receipt</x-button>
            @endif
            @if ($status === S::Pending)
                <form method="POST" action="{{ route('orders.cancel', $order) }}" onsubmit="return confirm('Cancel this order?')">
                    @csrf
                    <x-button type="submit" variant="ghost">Cancel order</x-button>
                </form>
            @endif
            @if (in_array($status, [S::Cancelled, S::Failed]) && $status !== S::Paid)
                <x-button :href="route('checkout.show', $order->course)" variant="outline">Back to checkout</x-button>
            @endif
        </div>
    </div>
</div>
@endsection
