{{--
  ADMIN LAYOUT (dark navy sidebar + top bar). Only for routes under the `admin` middleware.
  Sections: title, heading (top-bar title), actions (top-bar buttons), content. Stacks: head, scripts.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>@include('layouts.partials.head')<meta name="robots" content="noindex,nofollow"></head>
@php
    $user = auth()->user();
    $pendingPayments = \App\Models\Payment::whereIn('status', ['pending', 'review'])->count();
    $unreadMessages = \App\Models\ContactMessage::whereNull('read_at')->count();
    $groups = [
        'Overview' => [['Dashboard', 'admin.dashboard', 'admin.dashboard', 'home']],
        'Learning' => [
            ['Courses', 'admin.courses.index', 'admin.courses.*,admin.modules.*', 'book'],
            ['Quizzes', 'admin.quizzes.index', 'admin.quizzes.*,admin.questions.*', 'clipboard'],
            ['Packages', 'admin.bundles.index', 'admin.bundles.*', 'tag'],
            ['PDF library', null, 'admin.pdfs.*,admin.pdf-categories.*', 'book', [
                ['Documents', 'admin.pdfs.index', 'admin.pdfs.*', 'clipboard'],
                ['Categories', 'admin.pdf-categories.index', 'admin.pdf-categories.*', 'tag'],
            ]],
            ['Attempts', 'admin.attempts.index', 'admin.attempts.*', 'clock'],
            ['Analytics', 'admin.analytics', 'admin.analytics', 'chart'],
        ],
        'Sales' => [
            ['Course orders', 'admin.orders.courses', 'admin.orders.courses', 'receipt'],
            ['Quiz orders', 'admin.orders.quizzes', 'admin.orders.quizzes', 'clipboard'],
            ['PDF orders', 'admin.orders.pdfs', 'admin.orders.pdfs', 'receipt'],
            ['Payments', 'admin.payments.index', 'admin.payments.*', 'credit-card'],
            ['Coupons', 'admin.coupons.index', 'admin.coupons.*', 'tag'],
            ['Pricing', 'admin.pricing.index', 'admin.pricing.*', 'tag'],
        ],
        'Customers' => [
            ['Customers', 'admin.users.index', 'admin.users.*', 'users'],
        ],
        'People & content' => [
            ['Landing content', null, 'admin.landing.*,admin.testimonials.*,admin.faqs.*', 'star', [
                ['Page sections', 'admin.landing.index', 'admin.landing.*', 'sparkles'],
                ['Testimonials', 'admin.testimonials.index', 'admin.testimonials.*', 'chat'],
                ['FAQs', 'admin.faqs.index', 'admin.faqs.*', 'question'],
            ]],
            ['Theme colour', 'admin.theme.edit', 'admin.theme.*', 'sparkles'],
            ['Messages', 'admin.messages.index', 'admin.messages.*', 'chat'],
            ['Settings', 'admin.settings.edit', 'admin.settings.*', 'cog'],
            ['SEO', null, 'admin.seo.*,admin.redirects.*,admin.sitemap.*', 'search', [
                ['SEO settings', 'admin.seo.edit', 'admin.seo.edit,admin.seo.update', 'info'],
                ['robots.txt', 'admin.seo.robots', 'admin.seo.robots,admin.seo.robots.update', 'clipboard'],
                ['301 Redirects', 'admin.redirects.index', 'admin.redirects.*', 'arrow-right'],
                ['Sitemap', 'admin.sitemap.index', 'admin.sitemap.*', 'map-pin'],
            ]],
            ['Tracking & pixels', 'admin.tracking.edit', 'admin.tracking.*', 'chart'],
            ['Activity log', 'admin.activity.index', 'admin.activity.*', 'clock'],
        ],
    ];
@endphp
<body class="min-h-full bg-canvas" x-data="{ sidebar: false }" x-on:keydown.escape.window="sidebar = false">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow-pop">Skip to content</a>
    <div x-show="sidebar" x-cloak class="fixed inset-0 z-40 bg-navy-950/60 backdrop-blur-sm lg:hidden" x-on:click="sidebar = false"></div>

    <aside class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col on-dark bg-gradient-to-b from-navy-900 via-navy-950 to-navy-950 text-slate-300 shadow-pop transition-transform lg:translate-x-0"
        x-bind:class="sidebar ? 'translate-x-0' : ''" aria-label="Admin">
        <div class="flex h-16 items-center justify-between px-5">
            <a href="{{ route('admin.dashboard') }}" class="rounded-xl bg-white px-2.5 py-1.5"><img src="{{ \App\Support\Brand::logo() }}" alt="{{ config('app.name') }} admin" class="h-8 w-auto" width="109" height="32"></a>
            <button type="button" class="grid size-11 place-items-center rounded-full hover:bg-white/10 lg:hidden" x-on:click="sidebar = false" aria-label="Close menu"><x-icon name="x" /></button>
        </div>
        <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            @foreach ($groups as $group => $items)
                <div>
                    <p class="px-3 pb-1.5 text-[11px] font-bold tracking-widest text-sky-glow/90 uppercase">{{ $group }}</p>
                    @foreach ($items as $item)
                        @if (count($item) === 5 && is_array($item[4]))
                            {{-- Collapsible parent with sub-items (e.g. Landing content → Testimonials, FAQs) --}}
                            @php [$label, , $patterns, $icon, $children] = $item; $groupActive = request()->routeIs(...explode(',', $patterns)); @endphp
                            <div x-data="{ open: {{ $groupActive ? 'true' : 'false' }} }">
                                <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open"
                                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-sm font-semibold transition {{ $groupActive ? 'bg-white/10 text-white' : 'hover:bg-white/10 hover:text-white' }}">
                                    <x-icon :name="$icon" class="size-5" /> <span class="flex-1 text-left">{{ $label }}</span>
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" class="size-4 transition-transform duration-200" x-bind:class="open ? 'rotate-180' : ''" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                                </button>
                                <div x-show="open" x-collapse x-cloak class="mt-1 ml-5 space-y-1 border-l border-white/10 pl-2">
                                    @foreach ($children as [$cLabel, $cRoute, $cPatterns, $cIcon])
                                        @php $cActive = request()->routeIs(...explode(',', $cPatterns)); @endphp
                                        <a href="{{ route($cRoute) }}" @if ($cActive) aria-current="page" @endif
                                            class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition {{ $cActive ? 'bg-gradient-to-r from-brand-600 to-brand-500 text-white shadow-glow' : 'text-slate-400 hover:bg-white/10 hover:text-white' }}">
                                            <x-icon :name="$cIcon" class="size-4" /> <span class="flex-1">{{ $cLabel }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            @php [$label, $route, $patterns, $icon] = $item; $active = request()->routeIs(...explode(',', $patterns)); @endphp
                            <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                                class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-semibold transition {{ $active ? 'bg-gradient-to-r from-brand-600 to-brand-500 text-white shadow-glow' : 'hover:bg-white/10 hover:text-white' }}">
                                <x-icon :name="$icon" class="size-5" /> <span class="flex-1">{{ $label }}</span>
                                @if ($route === 'admin.payments.index' && $pendingPayments)
                                    <span class="rounded-full bg-gold-500 px-2 py-0.5 text-xs font-bold text-navy-950">{{ $pendingPayments }}</span>
                                @endif
                                @if ($route === 'admin.messages.index' && $unreadMessages)
                                    <span class="rounded-full bg-gold-500 px-2 py-0.5 text-xs font-bold text-navy-950">{{ $unreadMessages }}</span>
                                @endif
                            </a>
                        @endif
                    @endforeach
                </div>
            @endforeach
        </nav>
        <div class="border-t border-white/10 p-4 text-sm">
            <p class="truncate font-semibold text-white">{{ $user->name }}</p>
            <div class="mt-2 flex gap-2">
                <a href="{{ route('home') }}" class="flex-1 rounded-full bg-white/10 px-3 py-2 text-center transition hover:bg-white/20">View site</a>
                <form method="POST" action="{{ route('admin.logout') }}" class="flex-1">@csrf
                    <button type="submit" class="w-full rounded-full bg-white/10 px-3 py-2 transition hover:bg-white/20">Log out</button>
                </form>
            </div>
        </div>
    </aside>

    <div class="lg:pl-64">
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-line bg-white px-4 sm:px-6">
            <button type="button" class="grid size-11 place-items-center rounded-full hover:bg-slate-900/5 lg:hidden" x-on:click="sidebar = true" aria-label="Open menu"><x-icon name="menu" class="size-6" /></button>
            <h1 class="min-w-0 flex-1 truncate text-lg font-extrabold text-navy-900">@yield('heading', 'Admin')</h1>
            @yield('actions')
        </header>
        <main id="main" class="space-y-6 p-4 sm:p-6">
            <x-flash />
            @yield('content')
        </main>
    </div>
    @stack('scripts')
</body>
</html>
