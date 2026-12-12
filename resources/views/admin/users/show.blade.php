@extends('layouts.admin')
@section('title', $user->name)
@section('heading', $user->name)
@section('actions')
    <x-button :href="route('admin.users.edit', $user)" variant="outline" size="sm">Edit</x-button>
    <x-button :href="route('admin.users.index')" variant="ghost" size="sm">All users</x-button>
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 [&>*]:min-w-0">
        <x-card title="Account" class="lg:col-span-1">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Email</dt><dd class="break-all font-medium">{{ $user->email }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Phone</dt><dd>{{ $user->phone ?? '-' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Role</dt><dd>{{ $user->role->label() }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Email verified</dt><dd>{{ $user->email_verified_at ? $user->email_verified_at->format('d M Y') : 'No' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Joined</dt><dd>{{ $user->created_at->format('d M Y') }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Status</dt><dd><x-badge :variant="$user->is_active ? 'success' : 'danger'">{{ $user->is_active ? 'Active' : 'Deactivated' }}</x-badge></dd></div>
            </dl>
            <form method="POST" action="{{ route('admin.users.active', $user) }}" class="mt-5" x-data x-on:submit="if (! confirm(@js($user->is_active ? 'Deactivate this account? They will be signed out.' : 'Reactivate this account?'))) $event.preventDefault()">
                @csrf @method('PATCH')
                @if ($isSelf)
                    <p class="text-xs text-slate-500">You cannot deactivate your own account.</p>
                @else
                    <x-button type="submit" :variant="$user->is_active ? 'danger' : 'primary'" size="sm">{{ $user->is_active ? 'Deactivate account' : 'Activate account' }}</x-button>
                @endif
            </form>
        </x-card>

        <x-card title="Premium access" class="lg:col-span-2">
            @forelse ($user->enrollments as $e)
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 py-3 text-sm last:border-0">
                    <div><p class="font-medium text-navy-900">{{ $e->course?->title }}</p>
                        <p class="text-slate-500">Since {{ $e->enrolled_at?->format('d M Y') }}@if ($e->order_id) &middot; via order @else &middot; granted manually @endif</p></div>
                    <div class="flex items-center gap-3">
                        <x-admin.status :value="$e->status" />
                        @if ($e->isActive())
                            <form method="POST" action="{{ route('admin.enrollments.destroy', $e) }}" class="flex items-center gap-2" x-data x-on:submit="if (! confirm('Revoke premium access for this course?')) $event.preventDefault()">
                                @csrf @method('DELETE')
                                <input type="text" name="note" required minlength="3" maxlength="500" placeholder="Reason (required)" aria-label="Reason for revoking" class="w-44 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                <button type="submit" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-red-700 hover:bg-red-50">Revoke</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500">No premium access. This is a free account.</p>
            @endforelse

            <form method="POST" action="{{ route('admin.users.enrollments.store', $user) }}" class="mt-5 grid gap-3 rounded-xl bg-slate-50 p-4 md:grid-cols-3">
                @csrf
                <x-select name="course_id" label="Grant access to" :options="$courses" placeholder="Choose a course" required />
                <div class="md:col-span-2"><x-input name="note" label="Audit note" maxlength="500" required hint="Why is access being granted (for example: scholarship, offline payment)?" /></div>
                <div class="md:col-span-3"><x-button type="submit" size="sm">Grant premium</x-button></div>
            </form>
        </x-card>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-card title="Recent orders" :padding="false">
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($user->orders as $o)
                    <li class="flex items-center justify-between gap-3 px-5 py-3">
                        <div><a href="{{ route('admin.orders.show', $o) }}" class="font-medium text-brand-700 hover:underline">{{ $o->order_number }}</a><p class="text-slate-500">{{ $o->course?->title }} &middot; {{ \App\Support\Money::format($o->total) }}</p></div>
                        <x-admin.status :value="$o->status" />
                    </li>
                @empty
                    <li class="px-5 py-6 text-slate-500">No orders.</li>
                @endforelse
            </ul>
        </x-card>
        <x-card title="Recent quiz attempts" :padding="false">
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($attempts as $a)
                    <li class="flex items-center justify-between gap-3 px-5 py-3">
                        <div><a href="{{ route('admin.attempts.show', $a) }}" class="font-medium text-brand-700 hover:underline">{{ $a->quiz?->title }}</a><p class="text-slate-500">{{ $a->started_at?->format('d M Y H:i') }}@if ($a->percentage !== null) &middot; {{ $a->percentage }}%@endif</p></div>
                        <x-admin.status :value="$a->status" />
                    </li>
                @empty
                    <li class="px-5 py-6 text-slate-500">No attempts.</li>
                @endforelse
            </ul>
        </x-card>
    </div>
@endsection
