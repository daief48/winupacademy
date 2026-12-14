@extends('layouts.admin')
@section('title', 'Order '.$order->order_number)
@section('heading', 'Order '.$order->order_number)
@section('actions')<x-button :href="route('admin.orders.index')" variant="outline" size="sm">All orders</x-button>@endsection

@section('content')
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 [&>*]:min-w-0">
        <x-card title="Order" class="lg:col-span-2">
            <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2 [&_dt]:text-xs [&_dt]:font-semibold [&_dt]:tracking-wide [&_dt]:uppercase [&_dt]:text-slate-600">
                <div><dt class="text-slate-500">Status</dt><dd><x-admin.status :value="$order->status" /></dd></div>
                <div><dt class="text-slate-500">Placed</dt><dd>{{ $order->created_at->format('d M Y H:i') }}</dd></div>
                @if ($order->user_id)
                    <div><dt class="text-slate-500">Student</dt><dd><a class="font-medium text-brand-700 hover:underline" href="{{ route('admin.users.show', $order->user_id) }}">{{ $order->user?->name }}</a> ({{ $order->user?->email }})</dd></div>
                @else
                    <div><dt class="text-slate-500">Buyer</dt><dd>{{ $order->buyerName() ?: '-' }}<br><span class="text-slate-600">{{ $order->buyerPhone() ?: '-' }}@if ($order->buyerEmail()) · {{ $order->buyerEmail() }}@endif</span></dd></div>
                @endif
                @php $itemKind = match (true) { $order->isForBundle() => 'Package', $order->isForQuiz() => 'Quiz', $order->isForPdf() => 'Document', default => 'Course' }; @endphp
                <div><dt class="text-slate-500">{{ $itemKind }}</dt><dd>{{ $order->itemTitle() }}@if ($order->isForCourse() && $order->course?->duration_label) <span class="text-slate-500">({{ $order->course->duration_label }})</span>@endif</dd></div>
                <div><dt class="text-slate-500">Subtotal</dt><dd>{{ \App\Support\Money::format($order->subtotal) }}</dd></div>
                <div><dt class="text-slate-500">Discount</dt><dd>{{ \App\Support\Money::format($order->discount) }}@if ($order->coupon_code) ({{ $order->coupon_code }})@endif</dd></div>
                <div><dt class="text-slate-500">Total</dt><dd class="font-bold text-navy-900">{{ \App\Support\Money::format($order->total) }} {{ $order->currency }}</dd></div>
                <div><dt class="text-slate-500">Paid at</dt><dd>{{ $order->paid_at?->format('d M Y H:i') ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Refunded at</dt><dd>{{ $order->refunded_at?->format('d M Y H:i') ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Access</dt><dd>@if ($enrollment){{ $enrollment->status->label() }}@else None @endif</dd></div>
            </dl>
            @if ($order->admin_note)
                <div class="mt-4 rounded-lg bg-slate-50 p-3 text-sm"><p class="font-semibold text-navy-900">Admin notes</p><p class="whitespace-pre-line text-slate-700">{{ $order->admin_note }}</p></div>
            @endif
        </x-card>

        <x-card title="Refund">
            @if ($order->status === \App\Enums\OrderStatus::Paid)
                <form method="POST" action="{{ route('admin.orders.refund', $order) }}" class="space-y-3" x-data x-on:submit="if (! confirm('Mark this order refunded and remove access?')) $event.preventDefault()">
                    @csrf
                    <x-textarea name="note" label="Reason" rows="3" required hint="Recorded on the order. Return the money yourself through the gateway, bKash or Nagad." />
                    <x-button type="submit" variant="danger" size="sm">Mark refunded</x-button>
                </form>
            @else
                <p class="text-sm text-slate-500">Only paid orders can be refunded.</p>
            @endif
        </x-card>
    </div>

    <x-card title="Payments" :padding="false">
        <x-admin.table>
            <x-slot:head><th>#</th><th>Gateway</th><th>Amount</th><th>TrxID</th><th>Sender</th><th>Status</th><th>Reason</th><th></th></x-slot:head>
            @forelse ($order->payments as $p)
                <tr>
                    <td>{{ $p->id }}</td><td>{{ $p->gateway->label() }}</td><td>{{ \App\Support\Money::format($p->amount) }}</td>
                    <td class="font-mono text-xs">{{ $p->transaction_id ?? '-' }}</td><td>{{ $p->sender_number ?? '-' }}</td>
                    <td><x-admin.status :value="$p->status" /></td><td class="text-slate-600">{{ $p->failure_reason }}</td>
                    <td class="text-right"><a href="{{ route('admin.payments.show', $p) }}" class="font-semibold text-brand-700 hover:underline">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-slate-500">No payment attempts.</td></tr>
            @endforelse
        </x-admin.table>
    </x-card>
@endsection
