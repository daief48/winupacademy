@extends('layouts.admin')
@php
    $kind = $kind ?? 'course';
    $isCourse = $kind === 'course';
    $pageTitle = match ($kind) { 'quiz' => 'Quiz orders', 'pdf' => 'PDF orders', default => 'Course orders' };
    $itemLabel = match ($kind) { 'quiz' => 'Quiz / package', 'pdf' => 'Document', default => 'Course' };
@endphp
@section('title', $pageTitle)
@section('heading', $pageTitle)
@section('actions')<x-button :href="route('admin.orders.export', request()->query())" variant="outline" size="sm">Export CSV</x-button>@endsection

@section('content')
    @php
        $filters = [
            ['name' => 'status', 'label' => 'Status', 'options' => collect(\App\Enums\OrderStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all()],
            ['name' => 'gateway', 'label' => 'Gateway', 'options' => collect(\App\Enums\PaymentGateway::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all()],
        ];
        if ($isCourse) {
            $filters[] = ['name' => 'course', 'label' => 'Course', 'options' => $courses];
        }
    @endphp
    <x-admin.search placeholder="Order number, student, coupon or TrxID" :filters="$filters">
        <div><label class="sr-only" for="from">From date</label><input id="from" type="date" name="from" value="{{ request('from') }}" class=""></div>
        <div><label class="sr-only" for="to">To date</label><input id="to" type="date" name="to" value="{{ request('to') }}" class=""></div>
    </x-admin.search>

    @if ($orders->isEmpty())
        <x-empty-state title="No orders found" icon="receipt" />
    @else
        <x-admin.table>
            <x-slot:head><th>Order</th><th>Student</th><th>Phone</th><th>{{ $itemLabel }}</th><th>Total</th><th>Gateway</th><th>Status</th><th>Date</th><th></th></x-slot:head>
            @foreach ($orders as $o)
                <tr>
                    <td class="font-medium text-navy-900">{{ $o->order_number }}</td>
                    <td>{{ $o->buyerName() ?: '-' }}<p class="text-xs text-slate-500">{{ $o->buyerEmail() ?: '—' }}</p></td>
                    <td class="whitespace-nowrap text-slate-700">{{ $o->buyerPhone() ?: '-' }}</td>
                    <td>{{ $o->itemTitle() }}</td>
                    <td class="whitespace-nowrap">{{ \App\Support\Money::format($o->total) }}@if ($o->coupon_code)<p class="text-xs text-slate-500">{{ $o->coupon_code }}</p>@endif</td>
                    <td>{{ $o->payments->first()?->gateway->label() ?? '-' }}</td>
                    <td><x-admin.status :value="$o->status" /></td>
                    <td class="whitespace-nowrap text-slate-600">{{ $o->created_at->format('d M Y H:i') }}</td>
                    <td class="text-right"><a href="{{ route('admin.orders.show', $o) }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">Details</a></td>
                </tr>
            @endforeach
        </x-admin.table>
        {{ $orders->links() }}
    @endif
@endsection
