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
    // Neutral accent dots only (no official logos): pink = bKash family, orange = Nagad family, brand blue otherwise.
    $dots = ['bkash' => 'bg-pink-500', 'manual_bkash' => 'bg-pink-500', 'nagad' => 'bg-orange-500', 'manual_nagad' => 'bg-orange-500'];
    $tags = ['manual_bkash' => 'Manual check', 'manual_nagad' => 'Manual check', 'sandbox' => 'Test only'];
@endphp
<fieldset class="space-y-3">
    <legend class="sr-only">Payment method</legend>
    @forelse ($gateways as $gw)
        <label class="group relative flex min-h-[4.5rem] cursor-pointer items-center gap-4 rounded-2xl border border-line bg-white p-4 shadow-sm transition hover:border-brand-400 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50/60 has-[:checked]:shadow-card has-[:checked]:ring-2 has-[:checked]:ring-brand-600/25 has-[:focus-visible]:ring-4 has-[:focus-visible]:ring-brand-600/30">
            <input type="radio" name="gateway" value="{{ $gw->value }}" class="peer sr-only" required @checked(old('gateway', $selected ?? ($loop->first ? $gw->value : null)) === $gw->value)>
            <span class="relative grid size-11 shrink-0 place-items-center rounded-xl bg-slate-100 text-navy-800 transition peer-checked:bg-white peer-checked:text-brand-700" aria-hidden="true">
                <x-icon name="credit-card" class="size-6" />
                <span class="absolute -top-1 -right-1 size-3 rounded-full ring-2 ring-white {{ $dots[$gw->value] ?? 'bg-brand-500' }}"></span>
            </span>
            <span class="min-w-0 flex-1">
                <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <span class="text-base font-bold text-navy-900">{{ $gw->label() }}</span>
                    @isset($tags[$gw->value])<span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ $tags[$gw->value] }}</span>@endisset
                </span>
                <span class="mt-0.5 block text-sm text-slate-600">{{ $blurbs[$gw->value] ?? '' }}</span>
            </span>
            <span class="grid size-6 shrink-0 place-items-center rounded-full border-2 border-slate-300 bg-white text-transparent transition peer-checked:border-brand-600 peer-checked:bg-brand-600 peer-checked:text-white" aria-hidden="true"><x-icon name="check" class="size-3.5" /></span>
        </label>
    @empty
        <x-alert type="warning">Online payment is not available at the moment. Please contact us to enrol.</x-alert>
    @endforelse
    <x-error for="gateway" />
</fieldset>
