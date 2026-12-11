@extends('layouts.app')
@section('title', 'Choose a new password')

@section('content')
<x-student.auth-card title="Choose a new password">
    <form method="POST" action="{{ route('password.store') }}" class="space-y-4" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-input name="email" label="Email address" type="email" :value="$email" required autocomplete="username" />
        <x-input name="password" label="New password" type="password" required autocomplete="new-password" autofocus hint="At least 8 characters, with letters and numbers." />
        <x-input name="password_confirmation" label="Confirm new password" type="password" required autocomplete="new-password" />
        <x-button type="submit" block>Reset password</x-button>
    </form>
</x-student.auth-card>
@endsection
