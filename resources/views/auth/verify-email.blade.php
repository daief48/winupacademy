@extends('layouts.app')
@section('title', 'Verify your email')

@section('content')
<x-student.auth-card title="Verify your email" subtitle="We sent a verification link to {{ auth()->user()->email }}. Open it to unlock your dashboard and checkout.">
    <p class="text-sm text-slate-600">Did not get it? Check your spam folder or request a new link.</p>
    <div class="mt-4 flex flex-wrap items-center gap-3">
        <form method="POST" action="{{ route('verification.send') }}">@csrf
            <x-button type="submit">Resend verification email</x-button>
        </form>
        <form method="POST" action="{{ route('logout') }}">@csrf
            <x-button type="submit" variant="ghost">Log out</x-button>
        </form>
    </div>
    <p class="mt-4 text-sm text-slate-600">Wrong address? <a class="font-semibold text-brand-700 hover:underline" href="{{ route('profile.edit') }}">Update your email</a>.</p>
</x-student.auth-card>
@endsection
