{{--
  PUBLIC LAYOUT (sticky header + footer). Used by the landing site, auth pages, quiz and checkout pages.
  Sections: title, meta_description, content. Stacks: head, scripts.
  Optional section `main_class` replaces the <main> wrapper classes (e.g. for full-bleed heroes).
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>@include('layouts.partials.head')</head>
@php
    $user = auth()->user();
    $nav = [
        ['Home', 'home', 'home'],
        ['Courses', 'courses.index', 'courses.*'],
        ['Free Quizzes', 'quizzes.index', 'quizzes.*'],
        ['About', 'about', 'about'],
        ['FAQ', 'faq', 'faq'],
        ['Contact', 'contact', 'contact'],
    ];
    $dashboardRoute = $user?->isAdmin() ? 'admin.dashboard' : 'dashboard';
@endphp
<body class="flex min-h-full flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow-pop">Skip to content</a>

    <header x-data="{ open: false }" x-on:keydown.escape.window="open = false" class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur">
        <div class="container-page flex h-16 items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex shrink-0 items-center" aria-label="{{ config('app.name') }} home">
                <img src="{{ asset('images/brand/logo.png') }}" alt="{{ config('app.name') }}" class="h-10 w-auto" width="137" height="40">
            </a>

            <nav class="hidden items-center gap-1 lg:flex" aria-label="Main">
                @foreach ($nav as [$label, $route, $pattern])
                    <a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif
                        class="rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs($pattern) ? 'bg-brand-50 text-brand-700' : 'text-slate-700 hover:bg-slate-100 hover:text-navy-900' }}">{{ $label }}</a>
                @endforeach
            </nav>

            <div class="hidden items-center gap-2 lg:flex">
                @auth
                    <x-button :href="route($dashboardRoute)" variant="secondary" size="sm">{{ $user->isAdmin() ? 'Admin panel' : 'My dashboard' }}</x-button>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <x-button type="submit" variant="ghost" size="sm">Log out</x-button>
                    </form>
                @else
                    <x-button :href="route('login')" variant="ghost" size="sm">Log in</x-button>
                    <x-button :href="route('register')" size="sm">Get started</x-button>
                @endauth
            </div>

            <button type="button" class="grid size-10 place-items-center rounded-lg text-navy-900 hover:bg-slate-100 lg:hidden"
                x-on:click="open = !open" x-bind:aria-expanded="open" aria-controls="mobile-nav" aria-label="Toggle menu">
                <x-icon name="menu" x-show="!open" class="size-6" />
                <x-icon name="x" x-show="open" x-cloak class="size-6" />
            </button>
        </div>

        <div id="mobile-nav" x-show="open" x-cloak x-collapse class="border-t border-slate-200 bg-white lg:hidden">
            <nav class="container-page space-y-1 py-3" aria-label="Mobile">
                @foreach ($nav as [$label, $route, $pattern])
                    <a href="{{ route($route) }}" class="block rounded-lg px-3 py-2.5 text-base font-medium {{ request()->routeIs($pattern) ? 'bg-brand-50 text-brand-700' : 'text-slate-700 hover:bg-slate-100' }}">{{ $label }}</a>
                @endforeach
                <div class="flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                    @auth
                        <x-button :href="route($dashboardRoute)" variant="secondary">{{ $user->isAdmin() ? 'Admin panel' : 'My dashboard' }}</x-button>
                        <form method="POST" action="{{ route('logout') }}">@csrf<x-button type="submit" variant="outline">Log out</x-button></form>
                    @else
                        <x-button :href="route('login')" variant="outline">Log in</x-button>
                        <x-button :href="route('register')">Get started</x-button>
                    @endauth
                </div>
            </nav>
        </div>
    </header>

    @if (session()->hasAny(['success', 'error', 'warning', 'info', 'status']))
        <div class="container-page pt-4"><x-flash /></div>
    @endif

    <main id="main" class="@yield('main_class', 'flex-1')">
        @yield('content')
    </main>

    <footer class="mt-16 bg-navy-900 text-navy-100">
        <div class="container-page grid gap-10 py-12 md:grid-cols-4">
            <div class="md:col-span-2">
                <a href="{{ route('home') }}" class="inline-block rounded-lg bg-white px-3 py-2"><img src="{{ asset('images/brand/logo.png') }}" alt="{{ config('app.name') }}" class="h-9 w-auto" width="123" height="36"></a>
                <p class="mt-4 text-lg font-semibold text-white">{{ \App\Models\Setting::get('site.tagline', 'Learn. Certify. Grow.') }}</p>
                <p class="mt-2 max-w-md text-sm text-navy-200">Competency-based training and assessment preparation, with practice quizzes you can take any time.</p>
            </div>
            <div>
                <h2 class="text-sm font-semibold tracking-wide text-white uppercase">Explore</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    <li><a class="hover:text-white" href="{{ route('courses.index') }}">Courses</a></li>
                    <li><a class="hover:text-white" href="{{ route('quizzes.index') }}">Practice quizzes</a></li>
                    <li><a class="hover:text-white" href="{{ route('faq') }}">FAQ</a></li>
                    <li><a class="hover:text-white" href="{{ route('about') }}">About us</a></li>
                </ul>
            </div>
            <div>
                <h2 class="text-sm font-semibold tracking-wide text-white uppercase">Contact</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @if ($v = \App\Models\Setting::get('contact.address'))<li>{{ $v }}</li>@endif
                    @if ($v = \App\Models\Setting::get('contact.phone'))<li><a class="hover:text-white" href="tel:{{ preg_replace('/[^+\d]/', '', $v) }}">{{ $v }}</a></li>@endif
                    @if ($v = \App\Models\Setting::get('contact.email'))<li><a class="break-all hover:text-white" href="mailto:{{ $v }}">{{ $v }}</a></li>@endif
                    @if ($v = \App\Models\Setting::get('social.facebook'))<li><a class="hover:text-white" href="{{ $v }}" rel="noopener" target="_blank">Facebook</a></li>@endif
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10">
            <div class="container-page flex flex-col gap-2 py-5 text-xs text-navy-300 sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>
                <p class="flex gap-4">
                    <a class="hover:text-white" href="{{ route('privacy') }}">Privacy</a>
                    <a class="hover:text-white" href="{{ route('terms') }}">Terms</a>
                    <a class="hover:text-white" href="{{ route('refund-policy') }}">Refund policy</a>
                </p>
            </div>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
