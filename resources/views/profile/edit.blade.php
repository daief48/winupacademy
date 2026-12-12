@extends('layouts.dashboard')
@section('title', 'Profile')
@section('heading', 'Profile')

@section('content')
<section class="flex items-center gap-4 rounded-3xl border border-line bg-white p-5 shadow-card">
    <span class="grid size-16 shrink-0 place-items-center rounded-full bg-gradient-to-br from-accent to-brand-700 text-2xl font-extrabold text-white shadow-glow" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}</span>
    <div class="min-w-0"><p class="truncate text-lg font-extrabold text-navy-900">{{ $user->name }}</p><p class="truncate text-sm text-slate-600">{{ $user->email }}</p></div>
</section>
<div class="grid gap-6 lg:grid-cols-2 lg:items-start">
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
                        class="block w-full rounded-xl border bg-white px-4 py-3 text-base text-slate-900 shadow-sm transition focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none {{ $pe->has($field) ? 'border-red-500' : 'border-slate-300 hover:border-slate-400' }}">
                    @if ($pe->has($field))<p id="{{ $field }}-error" role="alert" class="mt-1 text-sm text-red-700">{{ $pe->first($field) }}</p>@endif
                </div>
            @endforeach
            <x-button type="submit">Update password</x-button>
        </form>
    </x-card>
</div>
@endsection
