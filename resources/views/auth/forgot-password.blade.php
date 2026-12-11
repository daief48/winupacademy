@extends('layouts.app')
@section('title', 'Forgot password')

@section('content')
<x-student.auth-card title="Reset your password" subtitle="Enter your email address and we will send you a reset link.">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4" novalidate>
        @csrf
        <x-input name="email" label="Email address" type="email" required autocomplete="email" autofocus />
        <x-button type="submit" block>Email reset link</x-button>
    </form>
    <x-slot:below><a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:underline">Back to log in</a></x-slot:below>
</x-student.auth-card>
@endsection
