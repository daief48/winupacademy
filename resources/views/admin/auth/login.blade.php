@section('title', 'Admin log in')
{{--
  ADMIN LOGIN (standalone, dark navy aurora). Totally separate from the student /login page.
  No student register / forgot-password links here. Posts to admin.login.store.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>@include('layouts.partials.head')<meta name="robots" content="noindex,nofollow"></head>
<body class="min-h-full bg-navy-950">
    <main class="on-dark bg-aurora relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10">
        <x-aurora :grid="true" :blobs="true" :noise="true" />

        <div class="relative w-full max-w-md">
            <div class="mb-6 flex flex-col items-center text-center">
                <span class="inline-grid size-14 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-glow" aria-hidden="true"><x-icon name="lock" class="size-7" /></span>
                <img src="{{ asset('images/brand/logo.png') }}" alt="{{ config('app.name') }}" class="mt-5 h-9 w-auto rounded-xl bg-white px-3 py-1.5 shadow-pop" width="123" height="36">
                <p class="mt-5 text-xs font-bold tracking-widest text-sky-glow uppercase">Admin control panel</p>
                <h1 class="mt-1 text-3xl font-extrabold text-white">Staff sign in</h1>
                <p class="mt-2 text-sm text-slate-300">Authorised administrators only.</p>
            </div>

            <div class="rounded-3xl border border-white/10 bg-white p-6 shadow-lift sm:p-8">
                <x-student.error-summary />
                <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-4" novalidate>
                    @csrf
                    <x-input name="email" label="Admin email" type="email" required autocomplete="username" autofocus />
                    <x-input name="password" label="Password" type="password" required autocomplete="current-password" />
                    <x-checkbox name="remember" label="Remember this device" />
                    <x-button type="submit" variant="navy" block>Sign in to admin</x-button>
                </form>
            </div>

            <p class="mt-6 text-center text-sm text-slate-400">
                <a href="{{ route('home') }}" class="font-semibold text-slate-200 hover:text-white hover:underline">Return to site</a>
            </p>
        </div>
    </main>
</body>
</html>
