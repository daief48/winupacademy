@extends('layouts.app')
@section('title', 'Buy · '.$bundle->title)
@section('meta_description', \Illuminate\Support\Str::limit($bundle->description ?? 'Buy this quiz package', 150))

@section('content')
<div class="container-page py-8 sm:py-12">
    <nav aria-label="Breadcrumb" class="mb-4 text-sm text-slate-600">
        <a href="{{ route('quizzes.index') }}" class="font-medium text-brand-700 hover:underline">Quizzes</a>
        <span aria-hidden="true">/</span> <span class="text-slate-700">{{ $bundle->title }}</span>
    </nav>

    <div class="mx-auto grid max-w-3xl gap-6 lg:grid-cols-5">
        <div class="lg:col-span-3">
            <x-card class="!rounded-3xl shadow-lift">
                <x-badge type="premium">Package</x-badge>
                <h1 class="mt-3 text-2xl font-extrabold sm:text-3xl">{{ $bundle->title }}</h1>
                @if ($bundle->description)<p class="mt-1 text-sm text-slate-600">{{ $bundle->description }}</p>@endif
                <p class="mt-3 text-3xl font-extrabold text-slate-900">{{ \App\Support\Money::format($bundle->price) }}</p>
                <p class="text-xs font-semibold text-emerald-700">{{ $bundle->quizzes->count() }} quizzes · unlimited attempts</p>

                @if ($methods === [])
                    <x-alert type="warning" class="mt-5">Online payment is not set up yet. Please contact support to buy this package.</x-alert>
                @else
                    <form method="POST" action="{{ route('bundles.buy.store', $bundle) }}" class="mt-6 space-y-5" x-data="{ busy: false }" x-on:submit="busy = true">
                        @csrf

                        @if ($isGuest)
                            <div class="space-y-4">
                                <h2 class="text-sm font-bold text-navy-900">Create your account</h2>
                                <p class="-mt-2 text-xs text-slate-500">You will log in with this email and password after your payment is approved.</p>
                                <x-input name="name" label="Full name" required autocomplete="name" />
                                <x-input name="email" label="Email address" type="email" required autocomplete="email" />
                                <x-input name="phone" label="Mobile number" type="tel" required autocomplete="tel" :value="old('phone')" hint="We'll use this to contact you about your order, e.g. 01712345678" />
                                <x-input name="password" label="Password" type="password" required autocomplete="new-password" hint="At least 6 characters" />
                            </div>
                            <hr class="border-line">
                        @endif

                        <div class="space-y-3">
                            <h2 class="text-sm font-bold text-navy-900">Payment</h2>
                            @if ($instructions)
                                <p class="rounded-xl bg-slate-50 p-3 text-sm text-slate-700">{{ $instructions }}</p>
                            @endif

                            <fieldset class="space-y-2">
                                <x-label>Payment method <span class="text-red-600">*</span></x-label>
                                @foreach ($methods as $key => $m)
                                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-slate-300 p-3 hover:border-brand-500 has-[:checked]:border-brand-600 has-[:checked]:ring-2 has-[:checked]:ring-brand-600/20">
                                        <span class="flex items-center gap-3">
                                            <input type="radio" name="method" value="{{ $key }}" @checked(old('method') === $key || (! old('method') && $loop->first)) required class="text-brand-600 focus:ring-brand-600">
                                            <span class="font-semibold text-navy-900">{{ $m['label'] }}</span>
                                        </span>
                                        @if ($m['number'])<span class="text-sm text-slate-600">Send to <strong>{{ $m['number'] }}</strong></span>@endif
                                    </label>
                                @endforeach
                                <x-error for="method" />
                            </fieldset>

                            <x-input name="sender_number" label="Your sender number" type="tel" required hint="The number you paid from, e.g. 01712345678" />
                            <x-input name="trx_id" label="Transaction ID (TrxID)" required hint="From your bKash/Nagad confirmation SMS" />
                        </div>

                        <x-button type="submit" size="lg" block x-bind:disabled="busy">Submit payment <x-icon name="arrow-right" class="size-4" /></x-button>
                    </form>
                @endif
            </x-card>
        </div>

        <aside class="lg:col-span-2 space-y-6">
            <x-card class="!rounded-3xl">
                <h2 class="text-sm font-bold text-navy-900">What's included</h2>
                <ul class="mt-3 space-y-2 text-sm text-slate-700">
                    @foreach ($bundle->quizzes as $quiz)
                        <li class="flex items-start gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-emerald-600" /> {{ $quiz->title }}</li>
                    @endforeach
                </ul>
            </x-card>

            <x-card class="!rounded-3xl">
                <h2 class="text-sm font-bold text-navy-900">How it works</h2>
                <ol class="mt-3 space-y-3 text-sm text-slate-600">
                    <li><strong>1.</strong> Send the money using bKash/Nagad to the number shown.</li>
                    <li><strong>2.</strong> Submit your TrxID and sender number here.</li>
                    <li><strong>3.</strong> We verify your payment and approve your account.</li>
                    <li><strong>4.</strong> Log in to take every quiz in this package — as many times as you like.</li>
                </ol>
                @guest
                    <p class="mt-4 text-center text-sm text-slate-600">Already have an account? <a class="font-semibold text-brand-700 hover:underline" href="{{ route('login') }}">Log in</a></p>
                @endguest
            </x-card>
        </aside>
    </div>
</div>
@endsection
