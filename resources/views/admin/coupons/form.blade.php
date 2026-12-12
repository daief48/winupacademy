@extends('layouts.admin')
@php $isNew = ! $coupon->exists; @endphp
@section('title', $isNew ? 'New coupon' : 'Edit coupon')
@section('heading', $isNew ? 'New coupon' : 'Edit coupon '.$coupon->code)
@section('actions')<x-button :href="route('admin.coupons.index')" variant="outline" size="sm">Back</x-button>@endsection

@section('content')
    <form method="POST" action="{{ $isNew ? route('admin.coupons.store') : route('admin.coupons.update', $coupon) }}" class="max-w-3xl space-y-5">
        @csrf @unless ($isNew) @method('PUT') @endunless
        <x-card>
            <div class="grid gap-5 md:grid-cols-2">
                <x-input name="code" label="Code" :value="$coupon->code" required maxlength="40" hint="Letters, numbers, - and _. Stored in uppercase." />
                <x-select name="type" label="Type" :options="['percent' => 'Percent off', 'fixed' => 'Fixed amount off (BDT)']" :value="$coupon->type" required />
                <x-input name="value" label="Value" type="number" step="0.01" min="0.01" :value="$coupon->value" required hint="Percent (max 100) or amount in BDT." />
                <x-input name="max_discount" label="Max discount (BDT, percent coupons)" type="number" step="0.01" min="0" :value="$coupon->max_discount" />
                <x-select name="course_id" label="Limit to course" :options="$courses" :value="$coupon->course_id" placeholder="All courses" />
                <x-input name="min_amount" label="Minimum order (BDT)" type="number" step="0.01" min="0" :value="$coupon->min_amount" />
                <x-input name="usage_limit" label="Total uses allowed" type="number" min="1" :value="$coupon->usage_limit" :hint="'Empty = unlimited. Used so far: '.($coupon->used_count ?? 0)" />
                <x-input name="per_user_limit" label="Uses per student" type="number" min="1" :value="$coupon->per_user_limit" />
                <x-input name="starts_at" label="Starts" type="datetime-local" :value="$coupon->starts_at?->format('Y-m-d\TH:i')" />
                <x-input name="expires_at" label="Expires" type="datetime-local" :value="$coupon->expires_at?->format('Y-m-d\TH:i')" />
                <div class="md:col-span-2"><x-admin.toggle name="is_active" label="Active" :checked="$coupon->is_active" /></div>
            </div>
        </x-card>
        <x-admin.form-actions><x-button type="submit">{{ $isNew ? 'Create coupon' : 'Save coupon' }}</x-button></x-admin.form-actions>
    </form>
@endsection
