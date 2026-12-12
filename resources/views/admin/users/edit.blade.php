@extends('layouts.admin')
@section('title', 'Edit user')
@section('heading', 'Edit: '.$user->name)
@section('actions')<x-button :href="route('admin.users.show', $user)" variant="outline" size="sm">Back</x-button>@endsection

@section('content')
    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="max-w-2xl space-y-5">
        @csrf @method('PUT')
        <x-card>
            <div class="space-y-5">
                <x-input name="name" label="Name" :value="$user->name" required maxlength="120" />
                <x-input name="email" label="Email" type="email" :value="$user->email" required />
                <x-input name="phone" label="Phone" :value="$user->phone" maxlength="30" />
                <x-select name="role" label="Role" :options="['student' => 'Student', 'admin' => 'Admin']" :value="$user->role" required
                    :hint="$isSelf ? 'You cannot remove your own admin role.' : 'Set to Student to reset an admin to a normal account.'" />
            </div>
        </x-card>
        <x-admin.form-actions><x-button type="submit">Save user</x-button></x-admin.form-actions>
    </form>
@endsection
