{{-- <x-admin.status :value="$order->status" /> : colour-coded badge for any status/enum value (always shows text). --}}
@props(['value'])
@php
    $raw = $value instanceof \BackedEnum ? $value->value : (string) $value;
    $label = method_exists($value, 'label') ? $value->label() : ucfirst(str_replace('_', ' ', $raw));
    $variant = match ($raw) {
        'paid', 'success', 'active', 'submitted', 'published', 'admin' => 'success',
        'review', 'pending', 'initiated', 'in_progress', 'draft' => 'warning',
        'failed', 'cancelled', 'revoked', 'expired', 'inactive' => 'danger',
        'refunded' => 'info',
        default => 'neutral',
    };
@endphp
<x-badge :variant="$variant" class="whitespace-nowrap">{{ $label }}</x-badge>
