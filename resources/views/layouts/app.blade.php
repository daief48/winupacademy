{{--
  PUBLIC LAYOUT (floating glass navbar + footer with CTA band). Used by the landing site, auth pages, quiz and checkout pages.
  Sections: title, meta_description, content. Stacks: head, scripts.
  Optional section `main_class` replaces the <main> wrapper classes.
  Pages that start with a dark hero (x-public.page-hero or the landing hero) pull up under the navbar with `-mt-[4.5rem] pt-[4.5rem]`.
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
    $showCta = request()->routeIs('home', 'courses.*', 'about', 'faq', 'contact', 'quizzes.index', 'privacy', 'terms', 'refund-policy');
@endphp
<body class="flex min-h-full flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow-pop">Skip to content</a>

    {{-- Fixed-height wrapper keeps the layout still; only the pill inside restyles on scroll. --}}
    <header x-data="{ open: false, scrolled: false }" x-init="scrolled = window.scrollY > 8" x-on:scroll.window.passive="scrolled = window.scrollY > 8"
        x-on:keydown.escape.window="open = false" class="pointer-events-none sticky top-0 z-40 h-[4.5rem]">
        <div class="container-page flex h-full items-center">
            <div class="glass pointer-events-auto relative !bg-white/90 flex w-full items-center justify-between gap-4 rounded-full py-2 pr-2 pl-5 transition-all duration-300"
                x-bind:class="scrolled ? 'shadow-lift' : 'shadow-card'">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center rounded-lg" aria-label="{{ config('app.name') }} home">
                    <img src="{{ asset('images/brand/logo.png') }}" alt="{{ config('app.name') }}" class="h-9 w-auto origin-left transition-transform duration-300" x-bind:class="scrolled ? 'scale-90' : ''" width="137" height="40">
                </a>

                <nav class="hidden items-center gap-0.5 lg:flex" aria-label="Main">
                    @foreach ($nav as [$label, $route, $pattern])
                        <a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif
                            class="rounded-full px-3.5 py-2 text-sm font-semibold transition {{ request()->routeIs($pattern) ? 'bg-navy-900 text-white shadow-sm' : 'text-slate-700 hover:bg-brand-50 hover:text-brand-700' }}">{{ $label }}</a>
                    @endforeach
                </nav>

                <div class="hidden items-center gap-1.5 lg:flex">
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

                <button type="button" class="grid size-11 place-items-center rounded-full text-navy-900 hover:bg-brand-50 lg:hidden"
                    x-on:click="open = !open" x-bind:aria-expanded="open" aria-controls="mobile-nav" aria-label="Toggle menu">
                    <x-icon name="menu" x-show="!open" class="size-6" />
                    <x-icon name="x" x-show="open" x-cloak class="size-6" />
                </button>

                <div id="mobile-nav" x-show="open" x-cloak x-transition.opacity.duration.150ms x-on:click.outside="open = false"
                    class="absolute inset-x-0 top-full mt-2 rounded-3xl border border-line bg-white p-3 shadow-pop lg:hidden">
                    <nav class="space-y-1" aria-label="Mobile">
                        @foreach ($nav as [$label, $route, $pattern])
                            <a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif
                                class="block rounded-2xl px-4 py-3 text-base font-semibold {{ request()->routeIs($pattern) ? 'bg-navy-900 text-white' : 'text-slate-700 hover:bg-brand-50' }}">{{ $label }}</a>
                        @endforeach
                        <div class="flex flex-wrap gap-2 border-t border-line pt-3">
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
            </div>
        </div>
    </header>

    @if (session()->hasAny(['success', 'error', 'warning', 'info', 'status']))
        <div class="container-page pt-2"><x-flash /></div>
    @endif

    <main id="main" class="@yield('main_class', 'flex-1')">
        @yield('content')
    </main>

    <footer class="on-dark relative mt-20 overflow-hidden bg-navy-950 text-slate-300">
        @if ($showCta)
            <div class="container-page relative -mt-0 pt-14">
                <div class="bg-aurora relative overflow-hidden rounded-[2rem] px-6 py-10 text-white shadow-pop ring-1 ring-white/10 sm:px-12 sm:py-14">
                    <x-aurora :blobs="false" />
                    <div class="relative flex flex-col items-start justify-between gap-6 lg:flex-row lg:items-center">
                        <div class="max-w-xl">
                            <h2 class="text-3xl leading-tight font-extrabold text-white sm:text-4xl">{{ \App\Models\Setting::get('site.tagline', 'Learn. Certify. Grow.') }}</h2>
                            <p class="mt-3 text-slate-300">Try a free practice quiz in minutes, or start the full course when you are ready.</p>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            @auth
                                <x-button :href="route($dashboardRoute)" variant="amber" size="lg">{{ $user->isAdmin() ? 'Admin panel' : 'My dashboard' }} <x-icon name="arrow-right" class="size-5" /></x-button>
                            @else
                                <x-button :href="route('register')" variant="amber" size="lg">Create free account <x-icon name="arrow-right" class="size-5" /></x-button>
                            @endauth
                            <x-button :href="route('quizzes.index')" variant="glass" size="lg">Try a free quiz</x-button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        <div class="container-page grid gap-10 py-14 md:grid-cols-4">
            <div class="md:col-span-2">
                <a href="{{ route('home') }}" class="inline-block rounded-xl bg-white px-3 py-2"><img src="{{ asset('images/brand/logo.png') }}" alt="{{ config('app.name') }}" class="h-9 w-auto" width="123" height="36" loading="lazy"></a>
                <p class="mt-5 text-xl font-extrabold text-white">{{ \App\Models\Setting::get('site.tagline', 'Learn. Certify. Grow.') }}</p>
                <p class="mt-2 max-w-md text-sm text-slate-300">Competency-based training and assessment preparation, with practice quizzes you can take any time.</p>
            </div>
            <div>
                <h2 class="text-xs font-bold tracking-widest text-white uppercase">Explore</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a class="transition hover:text-white" href="{{ route('courses.index') }}">Courses</a></li>
                    <li><a class="transition hover:text-white" href="{{ route('quizzes.index') }}">Practice quizzes</a></li>
                    <li><a class="transition hover:text-white" href="{{ route('faq') }}">FAQ</a></li>
                    <li><a class="transition hover:text-white" href="{{ route('about') }}">About us</a></li>
                </ul>
            </div>
            <div>
                <h2 class="text-xs font-bold tracking-widest text-white uppercase">Contact</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    @if ($v = \App\Models\Setting::get('contact.address'))<li>{{ $v }}</li>@endif
                    @if ($v = \App\Models\Setting::get('contact.phone'))<li><a class="transition hover:text-white" href="tel:{{ preg_replace('/[^+\d]/', '', $v) }}">{{ $v }}</a></li>@endif
                    @if ($v = \App\Models\Setting::get('contact.email'))<li><a class="break-all transition hover:text-white" href="mailto:{{ $v }}">{{ $v }}</a></li>@endif
                    @if ($v = \App\Models\Setting::get('social.facebook'))<li><a class="transition hover:text-white" href="{{ $v }}" rel="noopener" target="_blank">Facebook</a></li>@endif
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10">
            <div class="container-page flex flex-col gap-2 py-5 text-xs text-slate-400 sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>
                <p class="flex gap-4">
                    <a class="transition hover:text-white" href="{{ route('privacy') }}">Privacy</a>
                    <a class="transition hover:text-white" href="{{ route('terms') }}">Terms</a>
                    <a class="transition hover:text-white" href="{{ route('refund-policy') }}">Refund policy</a>
                </p>
            </div>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
