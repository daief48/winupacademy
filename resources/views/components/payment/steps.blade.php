{{-- Real checkout steps only: 1 Review order (checkout page), 2 Pay (gateway / manual / sandbox page), 3 Confirmation (order page).
     <x-payment.steps :current="1" :review-url="route('checkout.show', $course)" /> ; $state3 = 'current' by default; pass done to mark all complete. --}}
@props(['current' => 1, 'reviewUrl' => null, 'complete' => false])
@php
    $steps = [1 => 'Review order', 2 => 'Pay', 3 => 'Confirmation'];
@endphp
<nav aria-label="Checkout progress" {{ $attributes }}>
    <ol class="flex items-center gap-1.5 text-xs sm:gap-2 sm:text-sm">
        @foreach ($steps as $n => $label)
            @php
                $done = $complete || $n < $current;
                $now = ! $complete && $n === $current;
                $tag = ($done && $n === 1 && $reviewUrl) ? 'a' : 'span';
            @endphp
            <li class="flex items-center gap-1.5 sm:gap-2 {{ $loop->last ? '' : 'flex-1' }}">
                <{{ $tag }} @if ($tag === 'a') href="{{ $reviewUrl }}" @endif @if ($now) aria-current="step" @endif
                    class="inline-flex items-center gap-1.5 rounded-full py-1 pr-2.5 pl-1 font-semibold sm:gap-2 sm:pr-3 {{ $now ? 'bg-brand-600 text-white' : ($done ? 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200' : 'bg-white text-slate-600 ring-1 ring-line') }} {{ $tag === 'a' ? 'hover:bg-emerald-100' : '' }}">
                    <span class="grid size-6 place-items-center rounded-full text-xs {{ $now ? 'bg-white/20' : ($done ? 'bg-emerald-600 text-white' : 'bg-slate-100') }}" aria-hidden="true">
                        @if ($done)<x-icon name="check" class="size-3.5" />@else{{ $n }}@endif
                    </span>
                    <span class="whitespace-nowrap"><span class="sr-only">Step {{ $n }}: </span>{{ $label }}<span class="sr-only">{{ $done ? ' (completed)' : ($now ? ' (current step)' : ' (upcoming)') }}</span></span>
                </{{ $tag }}>
                @unless ($loop->last)<span class="h-px min-w-1 flex-1 {{ $done ? 'bg-emerald-300' : 'bg-line' }}" aria-hidden="true"></span>@endunless
            </li>
        @endforeach
    </ol>
</nav>
