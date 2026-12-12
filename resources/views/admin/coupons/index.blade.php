@extends('layouts.admin')
@section('title', 'Coupons')
@section('heading', 'Coupons')
@section('actions')<x-button :href="route('admin.coupons.create')" size="sm"><x-icon name="plus" class="size-4" /> New coupon</x-button>@endsection

@section('content')
    <x-admin.search placeholder="Search by code" :filters="[['name' => 'status', 'label' => 'Status', 'options' => ['active' => 'Active', 'inactive' => 'Inactive', 'expired' => 'Expired']]]" />
    @if ($coupons->isEmpty())
        <x-empty-state title="No coupons" icon="tag"><x-button :href="route('admin.coupons.create')">New coupon</x-button></x-empty-state>
    @else
        <x-admin.table>
            <x-slot:head><th>Code</th><th>Discount</th><th>Applies to</th><th>Used</th><th>Valid</th><th>Status</th><th class="text-right">Actions</th></x-slot:head>
            @foreach ($coupons as $c)
                <tr>
                    <td class="font-mono font-semibold text-navy-900">{{ $c->code }}</td>
                    <td>{{ $c->type === \App\Enums\CouponType::Percent ? rtrim(rtrim((string) $c->value, '0'), '.').'%' : \App\Support\Money::format($c->value) }}
                        @if ($c->max_discount)<p class="text-xs text-slate-500">max {{ \App\Support\Money::format($c->max_discount) }}</p>@endif</td>
                    <td>{{ $c->course?->title ?? 'All courses' }}@if ($c->min_amount)<p class="text-xs text-slate-500">min {{ \App\Support\Money::format($c->min_amount) }}</p>@endif</td>
                    <td>{{ $c->used_count }}{{ $c->usage_limit ? ' / '.$c->usage_limit : '' }}</td>
                    <td class="text-xs text-slate-600">{{ $c->starts_at?->format('d M Y') ?? 'now' }} to {{ $c->expires_at?->format('d M Y') ?? 'no expiry' }}</td>
                    <td>@if ($c->expires_at && $c->expires_at->isPast())<x-badge variant="danger">Expired</x-badge>@else<x-badge :variant="$c->is_active ? 'success' : 'neutral'">{{ $c->is_active ? 'Active' : 'Inactive' }}</x-badge>@endif</td>
                    <td class="space-x-1 text-right whitespace-nowrap">
                        <a href="{{ route('admin.coupons.edit', $c) }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">Edit</a>
                        <x-admin.delete :action="route('admin.coupons.destroy', $c)" :message="'Delete coupon '.$c->code.'?'" />
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        {{ $coupons->links() }}
    @endif
@endsection
