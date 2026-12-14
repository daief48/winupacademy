@extends('layouts.admin')
@section('title', 'Admin dashboard')
@section('heading', 'Dashboard')

@section('content')
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
        <x-admin.stat label="Revenue (paid orders)" :value="$stats['revenue']" :hint="$stats['revenue30'].' in the last 30 days'" icon="credit-card" :href="route('admin.orders.index', ['status' => 'paid'])" />
        <x-admin.stat label="Orders" :value="$stats['orders']" :hint="$stats['paidOrders'].' paid'" icon="receipt" :href="route('admin.orders.index')" />
        <x-admin.stat label="Students" :value="$stats['students']" :hint="$stats['newStudents'].' new in 30 days'" icon="users" :href="route('admin.users.index', ['role' => 'student'])" />
        <x-admin.stat label="Premium users" :value="$stats['premium']" hint="with an active enrolment" icon="star" :href="route('admin.users.index', ['premium' => 'yes'])" />
        <x-admin.stat label="Quiz attempts" :value="$stats['attempts']" :hint="$stats['attempts7'].' in the last 7 days'" icon="clipboard" :href="route('admin.attempts.index')" />
        <x-admin.stat label="Manual payments to review" :tone="$stats['pending'] > 0 ? 'warn' : 'default'" :value="$stats['pending']" hint="bKash / Nagad awaiting a decision" icon="clock" :href="route('admin.payments.index', ['view' => 'queue'])" />
    </div>

    @if ($stats['pending'] > 0)
        <x-alert type="warning" title="Payments need review">
            {{ $stats['pending'] }} manual payment(s) are waiting. <a class="font-semibold underline" href="{{ route('admin.payments.index', ['view' => 'queue']) }}">Open the review queue</a>.
        </x-alert>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3 [&>*]:min-w-0">
        <x-card title="Revenue, last 14 days (BDT)" class="xl:col-span-2">
            <x-admin.bars layout="columns" title="Paid orders per day" :items="$chart" empty="No paid orders yet." />
        </x-card>
        <x-card title="Pending manual payments" :padding="false">
            <ul class="divide-y divide-slate-100">
                @forelse ($pendingManual as $p)
                    <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                        <div class="min-w-0">
                            <p class="truncate font-medium text-navy-900">{{ $p->order?->buyerName() ?: '—' }}</p>
                            <p class="truncate text-slate-500">{{ $p->order?->itemTitle() }} &middot; {{ $p->transaction_id }}</p>
                        </div>
                        <a href="{{ route('admin.payments.show', $p) }}" class="shrink-0 font-semibold text-brand-700 hover:underline">Review</a>
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-slate-500">Nothing waiting.</li>
                @endforelse
            </ul>
        </x-card>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 [&>*]:min-w-0">
        <x-card title="Recent orders" :padding="false">
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($recentOrders as $o)
                    <li class="flex items-center justify-between gap-3 px-5 py-3">
                        <div class="min-w-0">
                            <a href="{{ route('admin.orders.show', $o) }}" class="font-medium text-brand-700 hover:underline">{{ $o->order_number }}</a>
                            <p class="truncate text-slate-500">{{ $o->buyerName() ?: '—' }} &middot; {{ \App\Support\Money::format($o->total) }}</p>
                        </div>
                        <x-admin.status :value="$o->status" />
                    </li>
                @empty
                    <li class="px-5 py-6 text-slate-500">No orders yet.</li>
                @endforelse
            </ul>
        </x-card>
        <x-card title="New users" :padding="false">
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($recentUsers as $u)
                    <li class="px-5 py-3">
                        <a href="{{ route('admin.users.show', $u) }}" class="font-medium text-brand-700 hover:underline">{{ $u->name }}</a>
                        <p class="truncate text-slate-500">{{ $u->email }} &middot; {{ $u->created_at->diffForHumans() }}</p>
                    </li>
                @empty
                    <li class="px-5 py-6 text-slate-500">No users yet.</li>
                @endforelse
            </ul>
        </x-card>
        <x-card title="Recent admin activity" :padding="false">
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($activity as $a)
                    <li class="px-5 py-3">
                        <p class="text-navy-900">{{ $a->description ?? $a->action }}</p>
                        <p class="text-slate-500">{{ $a->actor ?? 'System' }} &middot; {{ \Illuminate\Support\Carbon::parse($a->created_at)->diffForHumans() }}</p>
                    </li>
                @empty
                    <li class="px-5 py-6 text-slate-500">No activity recorded yet.</li>
                @endforelse
            </ul>
            <div class="border-t border-slate-100 px-5 py-3 text-sm"><a href="{{ route('admin.activity.index') }}" class="font-semibold text-brand-700 hover:underline">Full activity log</a></div>
        </x-card>
    </div>
@endsection
