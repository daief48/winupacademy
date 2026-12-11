@extends('layouts.dashboard')
@section('title', 'Profile')
@section('heading', 'Profile')

@section('content')
<div class="grid gap-6 lg:grid-cols-2">
    <x-card title="Personal details">
        <x-student.error-summary />
        <form method="POST" action="{{ route('profile.update') }}" class="space-y-4" novalidate>
            @csrf @method('PATCH')
            <x-input name="name" label="Full name" :value="$user->name" required autocomplete="name" />
            <x-input name="email" label="Email address" type="email" :value="$user->email" required autocomplete="email"
                hint="Changing your email means you must verify the new address." />
            @unless ($user->hasVerifiedEmail())
                <x-alert type="warning">Your email is not verified. <a class="font-semibold underline" href="{{ route('verification.notice') }}">Verify now</a>.</x-alert>
            @endunless
            <x-input name="phone" label="Mobile number (optional)" type="tel" inputmode="tel" :value="$user->phone" autocomplete="tel" hint="Bangladesh number, for example 01712345678." />
            <x-button type="submit">Save changes</x-button>
        </form>
    </x-card>

    <x-card title="Change password">
        <x-student.error-summary bag="updatePassword" />
        <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-4" novalidate>
            @csrf @method('PUT')
            @php $pe = $errors->getBag('updatePassword'); @endphp
            @foreach ([['current_password', 'Current password', 'current-password'], ['password', 'New password', 'new-password'], ['password_confirmation', 'Confirm new password', 'new-password']] as [$field, $label, $ac])
                <div class="space-y-1.5">
                    <x-label :for="$field" required>{{ $label }}</x-label>
                    <input type="password" name="{{ $field }}" id="{{ $field }}" required autocomplete="{{ $ac }}"
                        @if ($pe->has($field)) aria-invalid="true" aria-describedby="{{ $field }}-error" @endif
                        class="block w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/25 focus:outline-none {{ $pe->has($field) ? 'border-red-500' : 'border-slate-300' }}">
                    @if ($pe->has($field))<p id="{{ $field }}-error" role="alert" class="mt-1 text-sm text-red-600">{{ $pe->first($field) }}</p>@endif
                </div>
            @endforeach
            <x-button type="submit">Update password</x-button>
        </form>
    </x-card>
</div>
@endsection
