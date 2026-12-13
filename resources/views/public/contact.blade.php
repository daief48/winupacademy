@extends('layouts.app')
@section('title', 'Contact us')
@section('meta_description', 'Get in touch with '.config('app.name').' about courses, payment or access.')
@section('content')
    @include('public.partials.seo', ['seoTitle' => 'Contact us', 'seoDescription' => 'Get in touch with '.config('app.name').' about courses, payment or access.', 'jsonLd' => [\App\Http\Controllers\Site\LandingViewData::organizationLd()]])
    @php
        $v = fn (string $k) => \App\Models\Setting::get($k);
        $details = array_filter([
            ['icon' => 'phone', 'label' => 'Phone', 'value' => $v('contact.phone'), 'href' => 'tel:'.preg_replace('/[^+\d]/', '', (string) $v('contact.phone'))],
            ['icon' => 'mail', 'label' => 'Email', 'value' => $v('contact.email'), 'href' => 'mailto:'.$v('contact.email')],
            ['icon' => 'map-pin', 'label' => 'Address', 'value' => $v('contact.address'), 'href' => null],
            ['icon' => 'clock', 'label' => 'Working hours', 'value' => $v('contact.hours'), 'href' => null],
        ], fn ($d) => filled($d['value']));
        $socials = array_filter([
            'Facebook' => $v('social.facebook'), 'Instagram' => $v('social.instagram'), 'YouTube' => $v('social.youtube'),
            'LinkedIn' => $v('social.linkedin'), 'WhatsApp' => $v('social.whatsapp'),
        ], fn ($u) => is_string($u) && preg_match('#^https?://#i', $u));
    @endphp

    <x-public.page-hero eyebrow="Contact" title="We would love to hear from you" highlight="hear from you" subtitle="Ask about courses, payment or access. Send a message and we will reply by email or phone." />

    <div class="relative bg-dots">
        <div class="container-page relative z-10 py-12 sm:py-16">
            <div class="grid grid-cols-1 overflow-hidden rounded-[2rem] border border-line bg-white shadow-lift lg:grid-cols-12" data-reveal>
                {{-- Contact details --}}
                <div class="on-dark bg-aurora-soft relative overflow-hidden p-6 text-white sm:p-10 lg:col-span-5">
                    <x-aurora :blobs="false" />
                    <div class="relative flex h-full flex-col">
                        <h2 class="text-2xl font-extrabold text-white sm:text-3xl">Contact information</h2>
                        <p class="mt-2 text-slate-300">Reach us directly, whichever way is easiest for you.</p>

                        <ul class="mt-8 space-y-3">
                            @foreach ($details as $d)
                                <li>
                                    <{{ $d['href'] ? 'a' : 'div' }} @if ($d['href']) href="{{ $d['href'] }}" @endif class="flex items-start gap-4 rounded-2xl bg-white/5 p-4 ring-1 ring-white/10 transition {{ $d['href'] ? 'hover:bg-white/10 hover:ring-white/25' : '' }}">
                                        <x-icon-tile :name="$d['icon']" tone="glass" />
                                        <span class="min-w-0">
                                            <span class="block text-xs font-bold tracking-widest text-sky-glow uppercase">{{ $d['label'] }}</span>
                                            <span class="mt-0.5 block font-semibold break-words whitespace-pre-line text-white">{{ $d['value'] }}</span>
                                        </span>
                                    </{{ $d['href'] ? 'a' : 'div' }}>
                                </li>
                            @endforeach
                        </ul>

                        @if ($socials)
                            <div class="mt-auto pt-8">
                                <p class="text-xs font-bold tracking-widest text-slate-300 uppercase">Follow us</p>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    @foreach ($socials as $name => $url)
                                        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="rounded-full bg-white/10 px-4 py-2 text-sm font-semibold ring-1 ring-white/20 transition hover:bg-white hover:text-navy-900">{{ $name }}</a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Message form --}}
                <form method="POST" action="{{ route('contact.store') }}" class="space-y-5 p-6 sm:p-10 lg:col-span-7" novalidate>
                    @csrf
                    <div>
                        <h2 class="text-2xl font-extrabold text-navy-900 sm:text-3xl">Send us a message</h2>
                        <p class="mt-2 text-slate-600">Fields marked as required must be filled in.</p>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-input name="name" label="Your name" :value="old('name', auth()->user()?->name)" required autocomplete="name" />
                        <x-input name="email" type="email" label="Email" :value="old('email', auth()->user()?->email)" required autocomplete="email" />
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-input name="phone" type="tel" label="Phone (optional)" :value="old('phone', auth()->user()?->phone)" autocomplete="tel" />
                        <x-input name="subject" label="Subject (optional)" :value="old('subject')" />
                    </div>
                    <x-textarea name="message" label="Message" :value="old('message')" rows="6" required />
                    <div class="hidden" aria-hidden="true"><label>Leave this empty<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                    <x-button type="submit" size="lg" class="w-full sm:w-auto">Send message <x-icon name="arrow-right" class="size-5" /></x-button>
                </form>
            </div>

            <div class="mt-8 flex flex-col items-start gap-4 rounded-3xl border border-line bg-white p-6 shadow-card sm:flex-row sm:items-center" data-reveal>
                <x-icon-tile name="question" tone="soft" size="lg" />
                <div class="flex-1">
                    <h2 class="text-lg font-bold text-navy-900">Looking for a quick answer?</h2>
                    <p class="text-slate-600">Payment, access, quizzes and refunds are covered in our FAQ.</p>
                </div>
                <x-button :href="route('faq')" variant="outline">Read the FAQ</x-button>
            </div>
        </div>
    </div>
@endsection
