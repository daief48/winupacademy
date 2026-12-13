@extends('layouts.admin')
@section('title', 'Payments')
@section('heading', $queue ? 'Manual payment review queue' : 'Payments')
@section('actions')
    @if ($queue)
        <x-button :href="route('admin.payments.index')" variant="outline" size="sm">All payments</x-button>
    @else
        <x-button :href="route('admin.payments.index', ['view' => 'queue'])" size="sm">Review queue @if ($pending)<span class="rounded-full bg-amber-400 px-2 text-xs font-bold text-navy-950">{{ $pending }}</span>@endif</x-button>
    @endif
@endsection

@section('content')
    @if ($queue)
        <x-alert type="info">Check each TrxID in your bKash/Nagad merchant or personal account before approving. Oldest first.</x-alert>
    @endif
    <x-admin.search placeholder="TrxID, sender number, order or student" :filters="$queue ? [] : [
        ['name' => 'status', 'label' => 'Status', 'options' => collect(\App\Enums\PaymentStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all()],
        ['name' => 'gateway', 'label' => 'Gateway', 'options' => collect(\App\Enums\PaymentGateway::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all()],
    ]">@if ($queue)<input type="hidden" name="view" value="queue">@endif</x-admin.search>

    @if ($payments->isEmpty())
        <x-empty-state :title="$queue ? 'Nothing to review' : 'No payments found'" icon="credit-card" />
    @else
        <x-admin.table>
            <x-slot:head><th>#</th><th>Order</th><th>Student</th><th>Gateway</th><th>Amount</th><th>TrxID</th><th>Sender</th><th>Status</th><th>Date</th><th></th></x-slot:head>
            @foreach ($payments as $p)
                <tr>
                    <td>{{ $p->id }}</td>
                    <td><a href="{{ route('admin.orders.show', $p->order_id) }}" class="font-medium text-brand-700 hover:underline">{{ $p->order?->order_number }}</a></td>
                    <td>{{ $p->order?->buyerName() ?: '-' }}<p class="text-xs text-slate-500">{{ $p->order?->itemTitle() }}</p></td>
                    <td>{{ $p->gateway->label() }}</td>
                    <td class="whitespace-nowrap">{{ \App\Support\Money::format($p->amount) }}</td>
                    <td class="font-mono text-xs">{{ $p->transaction_id ?? '-' }}</td>
                    <td>{{ $p->sender_number ?? '-' }}</td>
                    <td><x-admin.status :value="$p->status" /></td>
                    <td class="whitespace-nowrap text-slate-600">{{ $p->created_at->format('d M H:i') }}</td>
                    <td class="text-right"><a href="{{ route('admin.payments.show', $p) }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">{{ $queue ? 'Review' : 'Details' }}</a></td>
                </tr>
            @endforeach
        </x-admin.table>
        {{ $payments->links() }}
    @endif
@endsection
