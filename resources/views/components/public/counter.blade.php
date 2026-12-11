{{-- Animated number from a settings-style string ("500+", "12", "1,200+", "98%"). Server-rendered text stays as the no-JS value.
     <x-public.counter :value="$S('stats.students')" class="text-4xl" /> --}}
@props(['value'])
@php
    $raw = trim((string) $value);
    $ok = preg_match('/^(\D*?)(\d[\d,]*(?:\.\d+)?)(.*)$/u', $raw, $m);
    $num = $ok ? str_replace(',', '', $m[2]) : null;
@endphp
@if ($ok)
    <span {{ $attributes->merge(['class' => 'tabular-nums']) }} data-count="{{ $num }}" data-prefix="{{ $m[1] }}" data-suffix="{{ $m[3] }}" data-comma="{{ str_contains($m[2], ',') ? 1 : 0 }}">{{ $raw }}</span>
@else
    <span {{ $attributes }}>{{ $raw }}</span>
@endif
