@extends('layouts.app')
@section('title', 'Track your order')
@section('meta_description', 'Check your course enrollment and payment status with your tracking number.')

@section('content')
@php use App\Enums\OrderStatus; @endphp
<div class="container-page py-8 sm:py-12">
    <div class="mx-auto max-w-lg">
        <x-card class="!rounded-3xl shadow-lift">
            <h1 class="text-2xl font-extrabold sm:text-3xl">Track your order</h1>
            <p class="mt-1 text-sm text-slate-600">Enter the tracking number from your enrollment and the phone number you used.</p>

            <form method="POST" action="{{ route('courses.tracking.lookup') }}" class="mt-6 space-y-4">
                @csrf
                <x-input name="order_number" label="Tracking number" required value="{{ old('order_number', $order?->order_number) }}" placeholder="WU-000000-XXXXXXXX" />
                <x-input name="phone" label="Phone number" type="tel" required placeholder="01712345678" />
                <x-button type="submit" size="lg" block>Check status <x-icon name="arrow-right" class="size-4" /></x-button>
            </form>
        </x-card>

        @isset($order)
            @php
                $paid = $order->status === OrderStatus::Paid;
                $review = $order->status === OrderStatus::Review;
            @endphp
            <x-card class="mt-6 !rounded-3xl shadow-lift">
                <div class="flex items-center gap-3">
                    <x-icon-tile :name="$paid ? 'check' : 'clock'" :tone="$paid ? 'brand' : 'amber'" />
                    <div>
                        <h2 class="text-lg font-extrabold">{{ $order->course?->title }}</h2>
                        <p class="text-sm text-slate-600">
                            @if ($paid) Payment verified — you are enrolled.
                            @elseif ($review) Payment received — verification in progress.
                            @else Status: {{ $order->status->label() }}.
                            @endif
                        </p>
                    </div>
                </div>

                <dl class="mt-5 space-y-2 rounded-2xl bg-slate-50 p-4 text-left text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Tracking number</dt><dd class="font-semibold text-navy-900">{{ $order->order_number }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Course</dt><dd class="font-semibold text-navy-900">{{ $order->course?->title }}</dd></div>
                    @if ($order->course?->duration_label)
                        <div class="flex justify-between"><dt class="text-slate-500">Duration</dt><dd class="font-semibold text-navy-900">{{ $order->course->duration_label }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-slate-500">Amount</dt><dd class="font-semibold text-navy-900">{{ \App\Support\Money::format($order->total) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Payment verified</dt><dd class="font-semibold {{ $paid ? 'text-emerald-700' : 'text-amber-700' }}">{{ $paid ? 'Yes' : 'Not yet' }}</dd></div>
                </dl>

                @isset($receiptUrl)
                    <x-button :href="$receiptUrl" size="lg" block class="mt-5">Download receipt (PDF) <x-icon name="arrow-right" class="size-4" /></x-button>
                @endisset
            </x-card>
        @endisset
    </div>
</div>
@endsection
