{{--
  STUDENT DASHBOARD LAYOUT (sidebar + top bar). For authenticated pages: dashboard, profile, history, orders.
  Sections: title, heading (optional page <h1> in the top bar), actions (optional top-bar buttons), content.
  Stacks: head, scripts.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>@include('layouts.partials.head')</head>
@php
    $user = auth()->user();
    $isPremium = app(\App\Services\AccessService::class)->hasAnyPremium($user);
    $nav = [
        ['Overview', 'dashboard', 'dashboard', 'home'],
        ['My courses', 'dashboard.courses', 'dashboard.course*', 'book'],
        ['Practice quizzes', 'quizzes.index', 'quizzes.*', 'clipboard'],
        ['Quiz history', 'dashboard.history', 'dashboard.history', 'clock'],
        ['Analytics', 'dashboard.analytics', 'dashboard.analytics', 'chart'],
        ['Orders & receipts', 'dashboard.orders', 'dashboard.orders', 'receipt'],
        ['Profile', 'profile.edit', 'profile.*', 'user'],
    ];
@endphp
<body class="min-h-full bg-slate-50" x-data="{ sidebar: false }" x-on:keydown.escape.window="sidebar = false">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow-pop">Skip to content</a>

    <div x-show="sidebar" x-cloak class="fixed inset-0 z-40 bg-navy-950/50 lg:hidden" x-on:click="sidebar = false"></div>

    <aside class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-slate-200 bg-white transition-transform lg:translate-x-0"
        x-bind:class="sidebar ? 'translate-x-0' : ''" aria-label="Dashboard">
        <div class="flex h-16 items-center justify-between border-b border-slate-100 px-5">
            <a href="{{ route('home') }}"><img src="{{ asset('images/brand/logo.png') }}" alt="{{ config('app.name') }}" class="h-9 w-auto" width="123" height="36"></a>
            <button type="button" class="grid size-9 place-items-center rounded-lg hover:bg-slate-100 lg:hidden" x-on:click="sidebar = false" aria-label="Close menu"><x-icon name="x" /></button>
        </div>
        <nav class="flex-1 space-y-1 overflow-y-auto p-4">
            @foreach ($nav as [$label, $route, $pattern, $icon])
                <a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs($pattern) ? 'bg-brand-50 text-brand-700' : 'text-slate-700 hover:bg-slate-100' }}">
                    <x-icon :name="$icon" class="size-5" /> {{ $label }}
                </a>
            @endforeach
        </nav>
        <div class="border-t border-slate-100 p-4">
            <div class="mb-3 flex items-center gap-3">
                <span class="grid size-10 place-items-center rounded-full bg-brand-600 text-sm font-bold text-white" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}</span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-navy-900">{{ $user->name }}</p>
                    <x-badge :type="$isPremium ? 'premium' : 'free'">{{ $isPremium ? 'Premium' : 'Free account' }}</x-badge>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <x-button type="submit" variant="outline" size="sm" block><x-icon name="logout" class="size-4" /> Log out</x-button>
            </form>
        </div>
    </aside>

    <div class="lg:pl-72">
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6">
            <button type="button" class="grid size-10 place-items-center rounded-lg hover:bg-slate-100 lg:hidden" x-on:click="sidebar = true" aria-label="Open menu"><x-icon name="menu" class="size-6" /></button>
            <h1 class="min-w-0 flex-1 truncate text-lg font-bold text-navy-900">@yield('heading', 'Dashboard')</h1>
            @yield('actions')
        </header>

        <main id="main" class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
            <x-flash />
            @yield('content')
        </main>
    </div>
    @stack('scripts')
</body>
</html>
