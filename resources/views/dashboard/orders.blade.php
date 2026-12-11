@extends('layouts.dashboard')
@section('title', 'Orders & receipts')
@section('heading', 'Orders & receipts')

@section('content')
<x-card :padding="false">
    @if ($orders->isEmpty())
        <div class="p-6"><x-empty-state title="No orders yet" description="When you purchase a course, your orders and receipts appear here."><x-button :href="route('courses.index')">Browse courses</x-button></x-empty-state></div>
    @else
        <div class="p-3 sm:p-4">
        <x-table>
            <x-slot:head>
                <th scope="col" class="px-3 py-2 text-left">Order</th>
                <th scope="col" class="px-3 py-2 text-left">Course</th>
                <th scope="col" class="px-3 py-2 text-left">Date</th>
                <th scope="col" class="px-3 py-2 text-left">Total</th>
                <th scope="col" class="px-3 py-2 text-left">Status</th>
                <th scope="col" class="px-3 py-2 text-right">Actions</th>
            </x-slot:head>
            @foreach ($orders as $order)
                @php $variant = match ($order->status->value) { 'paid' => 'success', 'pending', 'review' => 'warning', 'failed', 'cancelled' => 'danger', default => 'neutral' }; @endphp
                <tr>
                    <td class="px-3 py-2 font-mono text-xs">{{ $order->order_number }}</td>
                    <td class="px-3 py-2">{{ $order->course?->title }}</td>
                    <td class="px-3 py-2 whitespace-nowrap">{{ $order->created_at?->format('d M Y') }}</td>
                    <td class="px-3 py-2 whitespace-nowrap">{{ \App\Support\Money::format($order->total) }}</td>
                    <td class="px-3 py-2"><x-badge :variant="$variant">{{ $order->status->label() }}</x-badge></td>
                    <td class="px-3 py-2 text-right whitespace-nowrap">
                        <a class="font-medium text-brand-700 hover:underline" href="{{ route('orders.show', $order) }}">Details</a>
                        @if ($order->isPaid())
                            <span aria-hidden="true" class="text-slate-300"> | </span>
                            <a class="font-medium text-brand-700 hover:underline" href="{{ route('orders.receipt', $order) }}">Receipt</a>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $orders->links() }}</div>
    @endif
</x-card>
@endsection
