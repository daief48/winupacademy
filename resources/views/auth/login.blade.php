@extends('layouts.app')
@section('title', 'Log in')

@section('content')
<x-student.auth-card title="Welcome back" subtitle="Log in to take the paid quizzes you have purchased.">
    <form method="POST" action="{{ route('login.store') }}" class="space-y-4" novalidate>
        @csrf
        <x-input name="email" label="Email address" type="email" required autocomplete="username" autofocus />
        <x-input name="password" label="Password" type="password" required autocomplete="current-password" />
        <div class="flex items-center gap-3">
            <x-checkbox name="remember" label="Remember me" />
        </div>
        <x-button type="submit" block>Log in</x-button>
    </form>
    <x-slot:below>
        Looking for a free quiz? <a href="{{ route('quizzes.index') }}" class="font-semibold text-brand-700 hover:underline">Browse quizzes</a>
    </x-slot:below>
</x-student.auth-card>
@endsection
