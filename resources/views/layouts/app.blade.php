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
    $firstName = null;
    $initials = '';
    if ($user) {
        $parts = preg_split('/\s+/', trim($user->name)) ?: [];
        $firstName = $parts[0] ?? $user->name;
        $initials = mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1).(count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
    }
    $nav = [
        ['Home', 'home', 'home'],
        ['Courses', 'courses.index', 'courses.*'],
        ['Quizzes', 'quizzes.index', 'quizzes.*'],
        ['PDFs', 'pdfs.index', 'pdfs.*'],
        ['About', 'about', 'about'],
        ['FAQ', 'faq', 'faq'],
        ['Contact', 'contact', 'contact'],
    ];
    // Public (customer) navbar only ever links to the customer dashboard; admins reach their panel via /admin.
    $isAdminUser = (bool) $user?->isAdmin();
    $showCta = request()->routeIs('home', 'courses.*', 'about', 'faq', 'contact', 'quizzes.index', 'pdfs.index', 'pdfs.category', 'privacy', 'terms', 'refund-policy');
@endphp
<body class="flex min-h-full flex-col">
    <div class="scroll-progress" aria-hidden="true"></div>
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow-pop">Skip to content</a>

    {{-- Fixed-height wrapper keeps the layout still; only the pill inside restyles on scroll. --}}
    <header x-data="{ open: false, scrolled: false }" x-init="scrolled = window.scrollY > 8" x-on:scroll.window.passive="scrolled = window.scrollY > 8"
        x-on:keydown.escape.window="open = false" class="pointer-events-none sticky top-0 z-40 h-[4.5rem]">
        <div class="container-page flex h-full items-center">
            <div class="glass pointer-events-auto relative !bg-white/90 flex w-full items-center justify-between gap-4 rounded-full py-2 pr-2 pl-5 transition-all duration-300"
                x-bind:class="scrolled ? 'shadow-lift' : 'shadow-card'">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center rounded-lg" aria-label="{{ config('app.name') }} home">
                    <img src="{{ \App\Support\Brand::logo() }}" alt="{{ config('app.name') }}" class="h-9 w-auto origin-left transition-transform duration-300" x-bind:class="scrolled ? 'scale-90' : ''" width="137" height="40">
                </a>

                <nav class="hidden items-center gap-0.5 lg:flex" aria-label="Main">
                    @foreach ($nav as [$label, $route, $pattern])
                        <a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif
                            class="rounded-full px-3.5 py-2 text-sm font-semibold transition {{ request()->routeIs($pattern) ? 'bg-navy-900 text-white shadow-sm' : 'text-slate-700 hover:bg-brand-50 hover:text-brand-700' }}">{{ $label }}</a>
                    @endforeach
                </nav>

                <div class="hidden items-center gap-1.5 lg:flex">
                    @auth
                        <div class="relative" x-data="{ userMenu: false }" x-on:click.outside="userMenu = false" x-on:keydown.escape="userMenu = false">
                            <button type="button" x-on:click="userMenu = !userMenu" x-bind:aria-expanded="userMenu" aria-haspopup="true"
                                class="flex items-center gap-2 rounded-full border border-line bg-white py-1 pr-3 pl-1 text-sm font-semibold text-slate-700 transition hover:border-brand-300 hover:text-brand-700 hover:shadow-sm">
                                <span class="grid size-8 place-items-center rounded-full bg-gradient-to-br from-brand-500 to-brand-600 text-xs font-bold text-white">{{ $initials }}</span>
                                <span class="max-w-[9rem] truncate">{{ $firstName }}</span>
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" class="size-4 text-slate-400 transition-transform duration-200" x-bind:class="userMenu ? 'rotate-180' : ''" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                            </button>
                            <div x-show="userMenu" x-cloak x-transition.origin.top.right.duration.150ms
                                class="absolute right-0 z-50 mt-2 w-60 origin-top-right rounded-2xl border border-line bg-white p-2 shadow-pop">
                                <div class="px-3 py-2">
                                    <p class="truncate text-sm font-bold text-navy-900">{{ $user->name }}</p>
                                    <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                                </div>
                                <div class="my-1 h-px bg-line"></div>
                                @unless ($isAdminUser)
                                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-brand-50 hover:text-brand-700">
                                        <x-icon name="home" class="size-4" /> My quizzes
                                    </a>
                                @endunless
                                <form method="POST" action="{{ route('logout') }}">@csrf
                                    <button type="submit" class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-sm font-semibold text-slate-700 transition hover:bg-red-50 hover:text-red-600">
                                        <x-icon name="logout" class="size-4" /> Log out
                                    </button>
                                </form>
                            </div>
                        </div>
                    @else
                        <x-button :href="route('login')" variant="ghost" size="sm">Log in</x-button>
                        <x-button :href="route('quizzes.index')" size="sm">Browse quizzes</x-button>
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
                        <div class="space-y-2 border-t border-line pt-3">
                            @auth
                                <div class="flex items-center gap-3 px-1 pb-1">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-gradient-to-br from-brand-500 to-brand-600 text-sm font-bold text-white">{{ $initials }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-navy-900">{{ $user->name }}</p>
                                        <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                                    </div>
                                </div>
                                @unless ($isAdminUser)
                                    <x-button :href="route('dashboard')" variant="secondary" class="w-full justify-center">My quizzes</x-button>
                                @endunless
                                <form method="POST" action="{{ route('logout') }}">@csrf<x-button type="submit" variant="outline" class="w-full justify-center">Log out</x-button></form>
                            @else
                                <div class="flex flex-wrap gap-2">
                                    <x-button :href="route('login')" variant="outline" class="flex-1 justify-center">Log in</x-button>
                                    <x-button :href="route('quizzes.index')" class="flex-1 justify-center">Browse quizzes</x-button>
                                </div>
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
                                @unless ($isAdminUser)
                                    <x-button :href="route('dashboard')" variant="amber" size="lg">My quizzes <x-icon name="arrow-right" class="size-5" /></x-button>
                                @endunless
                            @endauth
                            <x-button :href="route('quizzes.index')" variant="glass" size="lg">Try a free quiz</x-button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        <div class="container-page grid gap-10 py-14 md:grid-cols-4">
            <div class="md:col-span-2">
                <a href="{{ route('home') }}" class="inline-block rounded-xl bg-white px-3 py-2"><img src="{{ \App\Support\Brand::logo() }}" alt="{{ config('app.name') }}" class="h-9 w-auto" width="123" height="36" loading="lazy"></a>
                <p class="mt-5 text-xl font-extrabold text-white">{{ \App\Models\Setting::get('site.tagline', 'Learn. Certify. Grow.') }}</p>
                <p class="mt-2 max-w-md text-sm text-slate-300">{{ \App\Models\Setting::get('site.description', 'Competency-based training and assessment preparation, with practice quizzes you can take any time.') }}</p>
            </div>
            <div>
                <h2 class="text-xs font-bold tracking-widest text-white uppercase">Explore</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a class="transition hover:text-white" href="{{ route('courses.index') }}">Courses</a></li>
                    <li><a class="transition hover:text-white" href="{{ route('quizzes.index') }}">Practice quizzes</a></li>
                    <li><a class="transition hover:text-white" href="{{ route('pdfs.index') }}">PDF library</a></li>
                    <li><a class="transition hover:text-white" href="{{ route('courses.tracking') }}">Track order</a></li>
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
    @include('public.partials.whatsapp-float')
    @stack('scripts')
</body>
</html>
