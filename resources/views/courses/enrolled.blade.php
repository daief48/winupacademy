@extends('layouts.app')
@section('title', 'Enrollment '.$order->order_number)
@section('meta_description', 'Your course enrollment status.')

@section('content')
@php
    use App\Enums\OrderStatus;
    $paid = $order->status === OrderStatus::Paid;
    $review = $order->status === OrderStatus::Review;
@endphp
<div class="container-page py-8 sm:py-12">
    <div class="mx-auto max-w-lg">
        <x-card class="!rounded-3xl shadow-lift text-center">
            <div class="flex justify-center">
                <x-icon-tile :name="$paid ? 'check' : 'clock'" :tone="$paid ? 'brand' : 'amber'" size="lg" />
            </div>

            @if ($paid)
                <h1 class="mt-4 text-2xl font-extrabold">Enrollment confirmed</h1>
                <p class="mt-2 text-sm text-slate-600">Your payment for <strong>{{ $order->course?->title }}</strong> is verified. We will contact you about getting started.</p>
            @elseif ($review)
                <h1 class="mt-4 text-2xl font-extrabold">Payment received</h1>
                <p class="mt-2 text-sm text-slate-600">Thank you! We are verifying your payment for <strong>{{ $order->course?->title }}</strong>. We will confirm your enrollment shortly.</p>
            @else
                <h1 class="mt-4 text-2xl font-extrabold">Order {{ $order->status->label() }}</h1>
                <p class="mt-2 text-sm text-slate-600">For <strong>{{ $order->course?->title }}</strong>.</p>
            @endif

            <dl class="mt-6 space-y-2 rounded-2xl bg-slate-50 p-4 text-left text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Tracking number</dt><dd class="font-semibold text-navy-900">{{ $order->order_number }}</dd></div>
                @if ($order->course?->duration_label)
                    <div class="flex justify-between"><dt class="text-slate-500">Duration</dt><dd class="font-semibold text-navy-900">{{ $order->course->duration_label }}</dd></div>
                @endif
                <div class="flex justify-between"><dt class="text-slate-500">Amount</dt><dd class="font-semibold text-navy-900">{{ \App\Support\Money::format($order->total) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Status</dt><dd class="font-semibold text-navy-900">{{ $order->status->label() }}</dd></div>
            </dl>

            <div class="mt-5 flex flex-col gap-2">
                <x-button :href="$receiptUrl" size="lg" block>Download receipt (PDF) <x-icon name="arrow-right" class="size-4" /></x-button>
                <x-button :href="route('courses.tracking')" variant="outline" size="sm" block>Track this order later</x-button>
            </div>

            <p class="mt-5 text-xs text-slate-500">Save your tracking number <strong>{{ $order->order_number }}</strong>. Track your order any time with this number and the phone you used.</p>
        </x-card>
    </div>
</div>
@endsection
