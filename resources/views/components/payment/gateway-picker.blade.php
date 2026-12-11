@props(['gateways' => [], 'selected' => null])
@php
    $blurbs = [
        'bkash' => 'Pay securely with your bKash account.',
        'nagad' => 'Pay securely with your Nagad account.',
        'sslcommerz' => 'Cards, mobile banking and internet banking.',
        'manual_bkash' => 'Send Money to our bKash number, then enter the TrxID. Verified by our team.',
        'manual_nagad' => 'Send Money to our Nagad number, then enter the TrxID. Verified by our team.',
        'sandbox' => 'Test payment for development. No real money.',
    ];
@endphp
<fieldset class="space-y-2">
    <legend class="sr-only">Payment method</legend>
    @forelse ($gateways as $gw)
        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white p-3.5 transition hover:border-brand-600 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
            <input type="radio" name="gateway" value="{{ $gw->value }}" class="mt-1 size-4 text-brand-600" required @checked(old('gateway', $selected ?? ($loop->first ? $gw->value : null)) === $gw->value)>
            <span>
                <span class="block text-sm font-semibold text-navy-900">{{ $gw->label() }}</span>
                <span class="block text-xs text-slate-600">{{ $blurbs[$gw->value] ?? '' }}</span>
            </span>
        </label>
    @empty
        <x-alert type="warning">Online payment is not available at the moment. Please contact us to enrol.</x-alert>
    @endforelse
    <x-error for="gateway" />
</fieldset>
