@extends('layouts.app')
@section('title', 'Order '.$order->order_number)
@section('meta_description', 'Your quiz purchase status.')

@section('content')
@php
    $paid = $order->status === \App\Enums\OrderStatus::Paid;
    $review = $order->status === \App\Enums\OrderStatus::Review;
@endphp
<div class="container-page py-8 sm:py-12">
    <div class="mx-auto max-w-lg">
        <x-card class="!rounded-3xl shadow-lift text-center">
            <div class="flex justify-center">
                <x-icon-tile :name="$paid ? 'check' : 'clock'" :tone="$paid ? 'brand' : 'amber'" size="lg" />
            </div>

            @if ($paid)
                <h1 class="mt-4 text-2xl font-extrabold">Payment approved</h1>
                <p class="mt-2 text-sm text-slate-600">Your account is active. Log in with your email and password to take <strong>{{ $order->itemTitle() }}</strong> — as many times as you like.</p>
                <x-button :href="route('login')" size="lg" block class="mt-5">Log in to start <x-icon name="arrow-right" class="size-4" /></x-button>
            @elseif ($review)
                <h1 class="mt-4 text-2xl font-extrabold">Payment received</h1>
                <p class="mt-2 text-sm text-slate-600">Thank you! We are verifying your payment for <strong>{{ $order->itemTitle() }}</strong>. Once approved, you can log in and take the quiz.</p>
            @else
                <h1 class="mt-4 text-2xl font-extrabold">Order {{ $order->status->label() }}</h1>
                <p class="mt-2 text-sm text-slate-600">For <strong>{{ $order->itemTitle() }}</strong>.</p>
            @endif

            <dl class="mt-6 space-y-2 rounded-2xl bg-slate-50 p-4 text-left text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Order number</dt><dd class="font-semibold text-navy-900">{{ $order->order_number }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Amount</dt><dd class="font-semibold text-navy-900">{{ \App\Support\Money::format($order->total) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Status</dt><dd class="font-semibold text-navy-900">{{ $order->status->label() }}</dd></div>
            </dl>

            <p class="mt-5 text-xs text-slate-500">Keep your order number for reference. This page updates once the admin approves your payment.</p>
        </x-card>
    </div>
</div>
@endsection
