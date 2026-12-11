@extends('layouts.app')
@section('title', $gateway->label().' payment')

@section('content')
<div class="container-page py-10">
    <div class="mx-auto max-w-xl space-y-6">
        <h1 class="text-2xl font-bold">Pay with {{ $method === 'bkash' ? 'bKash' : 'Nagad' }} (Send Money)</h1>

        <x-card>
            <ol class="list-decimal space-y-3 pl-5 text-sm text-slate-700">
                <li>Open your {{ $method === 'bkash' ? 'bKash' : 'Nagad' }} app and choose <strong>Send Money</strong> to
                    <strong class="select-all text-base text-navy-900">{{ $number }}</strong>.</li>
                <li>Send exactly <strong class="text-navy-900">{{ \App\Support\Money::format($order->total) }}</strong>.</li>
                <li>Copy the <strong>TrxID</strong> from the confirmation SMS and enter it below with the number you paid from.</li>
            </ol>
            @if ($instructions)<p class="mt-4 text-xs text-slate-500">{{ $instructions }}</p>@endif
        </x-card>

        <x-card title="Confirm your payment">
            <form method="POST" action="{{ route('orders.manual.store', [$order, $method]) }}" class="space-y-4">
                @csrf
                <x-input name="sender_number" label="Number you sent from" type="tel" inputmode="numeric" placeholder="01XXXXXXXXX" maxlength="20" required />
                <x-input name="trx_id" label="TrxID" placeholder="e.g. 8N7A6D5EE7" maxlength="30" autocomplete="off" required hint="8 to 12 letters and digits." />
                <x-button type="submit" block>Submit for verification</x-button>
            </form>
            <p class="mt-3 text-xs text-slate-500">Premium access is not active until our team verifies the payment. Order {{ $order->order_number }}.</p>
        </x-card>
        <a href="{{ route('orders.show', $order) }}" class="text-sm text-brand-700 underline">Back to order</a>
    </div>
</div>
@endsection
