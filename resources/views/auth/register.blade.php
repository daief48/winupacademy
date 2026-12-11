@extends('layouts.app')
@section('title', 'Create your account')

@section('content')
<x-student.auth-card title="Create your account" subtitle="Free to join. Take practice quizzes and upgrade whenever you are ready.">
    <form method="POST" action="{{ route('register.store') }}" class="space-y-4" novalidate>
        @csrf
        <x-input name="name" label="Full name" required autocomplete="name" autofocus />
        <x-input name="email" label="Email address" type="email" required autocomplete="email" />
        <x-input name="phone" label="Mobile number (optional)" type="tel" inputmode="tel" autocomplete="tel" hint="Bangladesh number, for example 01712345678." />
        <x-input name="password" label="Password" type="password" required autocomplete="new-password" hint="At least 8 characters, with letters and numbers." />
        <x-input name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" />
        <x-button type="submit" block>Create account</x-button>
        <p class="text-xs text-slate-500">By registering you agree to our <a class="underline" href="{{ route('terms') }}">Terms</a> and <a class="underline" href="{{ route('privacy') }}">Privacy Policy</a>.</p>
    </form>
    <x-slot:below>
        Already have an account? <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:underline">Log in</a>
    </x-slot:below>
</x-student.auth-card>
@endsection
