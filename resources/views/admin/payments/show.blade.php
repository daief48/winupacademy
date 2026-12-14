@extends('layouts.admin')
@section('title', 'Payment #'.$payment->id)
@section('heading', 'Payment #'.$payment->id)
@section('actions')<x-button :href="route('admin.payments.index', ['view' => 'queue'])" variant="outline" size="sm">Review queue</x-button>@endsection

@section('content')
    @php $order = $payment->order; @endphp
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 [&>*]:min-w-0">
        <x-card title="Payment" class="lg:col-span-2">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-canvas p-4"><div><p class="text-xs font-semibold tracking-wide text-slate-600 uppercase">Amount paid</p><p class="text-3xl font-extrabold text-navy-900 tabular-nums">{{ \App\Support\Money::format($payment->amount) }}</p></div><x-admin.status :value="$payment->status" /></div>
            <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2 [&_dt]:text-xs [&_dt]:font-semibold [&_dt]:tracking-wide [&_dt]:uppercase [&_dt]:text-slate-600">
                <div><dt class="text-slate-500">Status</dt><dd><x-admin.status :value="$payment->status" /></dd></div>
                <div><dt class="text-slate-500">Gateway</dt><dd>{{ $payment->gateway->label() }}</dd></div>
                <div><dt class="text-slate-500">Amount paid</dt><dd class="font-bold text-navy-900">{{ \App\Support\Money::format($payment->amount) }} {{ $payment->currency }}</dd></div>
                <div><dt class="text-slate-500">Order total</dt><dd>{{ \App\Support\Money::format($order->total) }} {{ $order->currency }}</dd></div>
                <div><dt class="text-slate-500">TrxID</dt><dd class="font-mono">{{ $payment->transaction_id ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Sender number</dt><dd>{{ $payment->sender_number ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Gateway payment id</dt><dd class="break-all font-mono text-xs">{{ $payment->gateway_payment_id ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Submitted</dt><dd>{{ $payment->created_at->format('d M Y H:i') }}</dd></div>
                <div><dt class="text-slate-500">Verified</dt><dd>{{ $payment->verified_at?->format('d M Y H:i') ?? '-' }}@if ($payment->verifier) by {{ $payment->verifier->name }}@endif</dd></div>
                <div><dt class="text-slate-500">Reason / note</dt><dd>{{ $payment->failure_reason ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Order</dt><dd><a class="font-medium text-brand-700 hover:underline" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a> <x-admin.status :value="$order->status" /></dd></div>
                <div><dt class="text-slate-500">Customer / {{ $order->isForBundle() ? 'package' : ($order->isForQuiz() ? 'quiz' : ($order->isForPdf() ? 'document' : 'course')) }}</dt><dd>{{ $order->buyerName() ?: '-' }} ({{ $order->buyerEmail() ?: $order->buyerPhone() ?: '-' }})<br>{{ $order->itemTitle() }}</dd></div>
            </dl>
            @if (\App\Support\Money::toPaisa($payment->amount) < \App\Support\Money::toPaisa($order->total))
                <x-alert type="warning" class="mt-4">The amount is lower than the order total. Approving will fail; reject it or ask the student to pay the difference.</x-alert>
            @endif
        </x-card>

        <div class="space-y-6">
            @if ($canApprove)
                <x-card title="Approve" class="ring-2 ring-emerald-500/40">
                    <form method="POST" action="{{ route('admin.payments.approve', $payment) }}" class="space-y-3" x-data x-on:submit="if (! confirm('Approve this payment and grant access?')) $event.preventDefault()">
                        @csrf
                        <x-textarea name="note" label="Note (optional)" rows="2" />
                        <x-button type="submit" block class="!bg-none !bg-emerald-700 hover:!bg-emerald-800"><x-icon name="check" class="size-5" /> Approve and grant access</x-button>
                    </form>
                </x-card>
            @endif
            @if ($canReject)
                <x-card title="Reject" class="ring-2 ring-red-500/30">
                    <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" class="space-y-3" x-data x-on:submit="if (! confirm('Reject this payment? Nothing will be granted.')) $event.preventDefault()">
                        @csrf
                        <x-textarea name="note" label="Reason" rows="2" required hint="Kept on the payment and the order." />
                        <x-button type="submit" variant="danger" block><x-icon name="x" class="size-5" /> Reject payment</x-button>
                    </form>
                </x-card>
            @endif
            @unless ($canApprove || $canReject)
                <x-card title="Decision"><p class="text-sm text-slate-500">No action is available for this payment.</p></x-card>
            @endunless
        </div>
    </div>

    @if ($order->payments->count() > 1)
        <x-card title="Other payments on this order" :padding="false">
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($order->payments->where('id', '!=', $payment->id) as $other)
                    <li class="flex items-center justify-between px-5 py-3"><a class="text-brand-700 hover:underline" href="{{ route('admin.payments.show', $other) }}">#{{ $other->id }} {{ $other->gateway->label() }} {{ $other->transaction_id }}</a><x-admin.status :value="$other->status" /></li>
                @endforeach
            </ul>
        </x-card>
    @endif

    @if ($payload)
        <x-card title="Gateway payload (read-only, secrets redacted)">
            <pre class="max-h-96 overflow-auto rounded-lg bg-slate-900 p-4 text-xs text-slate-100">{{ $payload }}</pre>
        </x-card>
    @endif
@endsection
