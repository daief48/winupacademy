@extends('layouts.admin')
@section('title', 'Customers')
@section('heading', 'Customers')

@section('content')
    <x-admin.search placeholder="Search name, email or phone" :filters="[
        ['name' => 'role', 'label' => 'Role', 'options' => ['student' => 'Student', 'admin' => 'Admin']],
        ['name' => 'status', 'label' => 'Account', 'options' => ['active' => 'Active', 'inactive' => 'Deactivated']],
        ['name' => 'premium', 'label' => 'Premium', 'options' => ['yes' => 'Purchased / premium', 'no' => 'Free']],
    ]" />

    @if ($users->isEmpty())
        <x-empty-state title="No users found" icon="users" />
    @else
        <x-admin.table>
            <x-slot:head><th>User</th><th>Role</th><th>Plan</th><th>Orders</th><th>Attempts</th><th>Joined</th><th>Status</th><th class="text-right">Actions</th></x-slot:head>
            @foreach ($users as $u)
                <tr>
                    <td class="font-medium text-navy-900">{{ $u->name }}<p class="text-xs font-normal text-slate-500">{{ $u->email }}@if ($u->phone) &middot; {{ $u->phone }}@endif</p></td>
                    <td>{{ $u->role->label() }}</td>
                    <td>@if ($u->active_enrollments_count)<x-badge type="premium" />@else<x-badge type="free" />@endif</td>
                    <td>{{ $u->orders_count }}</td>
                    <td>{{ $u->quiz_attempts_count }}</td>
                    <td class="whitespace-nowrap text-slate-600">{{ $u->created_at->format('d M Y') }}</td>
                    <td><x-badge :variant="$u->is_active ? 'success' : 'danger'">{{ $u->is_active ? 'Active' : 'Deactivated' }}</x-badge></td>
                    <td class="space-x-1 text-right whitespace-nowrap">
                        <a href="{{ route('admin.users.show', $u) }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">View</a>
                        <a href="{{ route('admin.users.edit', $u) }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">Edit</a>
                        @unless ($u->id === auth()->id())
                            <form method="POST" action="{{ route('admin.users.active', $u) }}" class="inline"
                                @if ($u->is_active) onsubmit="return confirm('Deactivate this account? They will be signed out on their next request.')" @endif>
                                @csrf @method('PATCH')
                                @if ($u->is_active)
                                    <button type="submit" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-red-600 transition hover:bg-red-50">Deactivate</button>
                                @else
                                    <button type="submit" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-emerald-600 transition hover:bg-emerald-50">Activate</button>
                                @endif
                            </form>
                        @endunless
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        {{ $users->links() }}
    @endif
@endsection
