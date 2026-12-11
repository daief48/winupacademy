@extends('layouts.app')
@section('title', 'Log in')

@section('content')
<x-student.auth-card title="Welcome back" subtitle="Log in to continue learning and track your quiz results.">
    <form method="POST" action="{{ route('login.store') }}" class="space-y-4" novalidate>
        @csrf
        <x-input name="email" label="Email address" type="email" required autocomplete="username" autofocus />
        <x-input name="password" label="Password" type="password" required autocomplete="current-password" />
        <div class="flex items-center justify-between gap-3">
            <x-checkbox name="remember" label="Remember me" />
            <a href="{{ route('password.request') }}" class="text-sm font-medium text-brand-700 hover:underline">Forgot password?</a>
        </div>
        <x-button type="submit" block>Log in</x-button>
    </form>
    <x-slot:below>
        New to {{ config('app.name') }}? <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:underline">Create an account</a>
    </x-slot:below>
</x-student.auth-card>
@endsection
