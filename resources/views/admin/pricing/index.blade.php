@extends('layouts.admin')
@section('title', 'Pricing')
@section('heading', 'Pricing and discounts')
@section('actions')<x-button :href="route('admin.coupons.index')" variant="outline" size="sm">Coupons</x-button>@endsection

@section('content')
    <x-alert type="info">The price shown to students is the discount price while the discount is active, otherwise the regular price. Orders always use the price at checkout time.</x-alert>
    @forelse ($courses as $course)
        <x-card :title="$course->title">
            <x-slot:header>
                @if ($pricing->isDiscountActive($course))<x-badge variant="success">Discount live: {{ $pricing->discountPercent($course) }}% off</x-badge>@else<x-badge>No active discount</x-badge>@endif
            </x-slot:header>
            <form method="POST" action="{{ route('admin.pricing.update', $course) }}" class="grid items-end gap-4 md:grid-cols-4">
                @csrf @method('PATCH')
                <x-input name="price" label="Price (BDT)" type="number" step="0.01" min="0" :value="$course->price" required :id="'price-'.$course->id" />
                <x-input name="discount_price" label="Discount price (BDT)" type="number" step="0.01" min="0" :value="$course->discount_price" :id="'dp-'.$course->id" />
                <x-input name="discount_ends_at" label="Discount ends" type="datetime-local" :value="$course->discount_ends_at?->format('Y-m-d\TH:i')" :id="'de-'.$course->id" />
                <x-button type="submit" variant="secondary">Save</x-button>
            </form>
        </x-card>
    @empty
        <x-empty-state title="No courses" icon="tag" />
    @endforelse
@endsection
