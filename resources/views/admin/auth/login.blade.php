@section('title', 'Admin log in')
{{--
  ADMIN LOGIN (standalone, split-screen). Totally separate from the student /login page.
  No student register / forgot-password links here. Posts to admin.login.store.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>@include('layouts.partials.head')<meta name="robots" content="noindex,nofollow"></head>
<body class="min-h-full overflow-x-hidden bg-navy-950">
    <main class="lg:grid lg:min-h-screen lg:grid-cols-[1.05fr_1fr] xl:grid-cols-2">
        {{-- Brand / security panel (desktop) --}}
        <section class="on-dark bg-aurora relative hidden overflow-hidden lg:flex lg:min-h-screen lg:flex-col lg:justify-between lg:p-12 xl:p-16">
            <x-aurora :grid="true" :blobs="true" :noise="true" />

            <a href="{{ route('home') }}" class="relative inline-flex w-fit items-center gap-3" aria-label="{{ config('app.name') }} home">
                <img src="{{ asset('images/brand/logo.png') }}" alt="{{ config('app.name') }}" class="h-9 w-auto rounded-xl bg-white px-3 py-1.5 shadow-pop" width="123" height="36">
            </a>

            <div class="relative max-w-md">
                <p class="text-xs font-bold tracking-[0.2em] text-sky-glow uppercase">Admin control panel</p>
                <h2 class="mt-4 text-4xl leading-[1.1] font-extrabold text-white xl:text-5xl">Run the academy with confidence.</h2>
                <p class="mt-5 text-base leading-relaxed text-slate-300">Manage courses, quizzes, enrolments and payments from one secure dashboard built for your team.</p>

                <ul class="mt-10 space-y-5" role="list">
                    <li class="flex items-start gap-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white/10 ring-1 ring-white/15"><x-icon name="lock" class="size-5 text-sky-glow" /></span>
                        <span><span class="block font-semibold text-white">Secure, staff-only access</span><span class="text-sm text-slate-300">Role-based sign in, separate from student accounts.</span></span>
                    </li>
                    <li class="flex items-start gap-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white/10 ring-1 ring-white/15"><x-icon name="chart" class="size-5 text-sky-glow" /></span>
                        <span><span class="block font-semibold text-white">Live analytics</span><span class="text-sm text-slate-300">Revenue, enrolments and quiz performance at a glance.</span></span>
                    </li>
                    <li class="flex items-start gap-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white/10 ring-1 ring-white/15"><x-icon name="cog" class="size-5 text-sky-glow" /></span>
                        <span><span class="block font-semibold text-white">Full content control</span><span class="text-sm text-slate-300">Courses, pricing and the landing studio in one place.</span></span>
                    </li>
                </ul>
            </div>

            <p class="relative text-xs text-slate-400">&copy; {{ date('Y') }} {{ config('app.name') }}. Authorised administrators only.</p>
        </section>

        {{-- Sign-in form --}}
        <section class="relative flex min-h-screen min-w-0 items-center justify-center bg-canvas px-4 py-10 sm:px-6 lg:min-h-0">
            <div class="w-full max-w-md">
                {{-- Compact brand for mobile --}}
                <div class="mb-10 flex justify-center lg:hidden">
                    <img src="{{ asset('images/brand/logo.png') }}" alt="{{ config('app.name') }}" class="h-9 w-auto rounded-xl bg-white px-3 py-1.5 shadow-card ring-1 ring-line" width="123" height="36">
                </div>

                <div class="mb-6">
                    <span class="inline-grid size-12 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-glow" aria-hidden="true"><x-icon name="lock" class="size-6" /></span>
                    <h1 class="mt-5 text-3xl font-extrabold text-navy-900">Admin sign in</h1>
                    <p class="mt-2 text-sm text-slate-600">Enter your administrator credentials to continue.</p>
                </div>

                <div class="rounded-3xl border border-line bg-white p-6 shadow-lift sm:p-8">
                    <x-student.error-summary />
                    <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-5" novalidate>
                        @csrf
                        <x-input name="email" label="Admin email" type="email" required autocomplete="username" autofocus placeholder="you@winupacademy.com" />
                        <x-input name="password" label="Password" type="password" required autocomplete="current-password" placeholder="••••••••" />
                        <x-checkbox name="remember" label="Remember this device" />
                        <x-button type="submit" variant="navy" block>Sign in to admin <x-icon name="arrow-right" class="size-4" /></x-button>
                    </form>
                </div>

                <p class="mt-8 text-center text-sm text-slate-500">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 font-semibold text-slate-700 transition hover:text-brand-700">
                        <x-icon name="arrow-right" class="size-4 rotate-180" /> Return to main site
                    </a>
                </p>
            </div>
        </section>
    </main>
</body>
</html>
