@extends('layouts.app')
@section('title', 'Contact us')
@section('meta_description', 'Get in touch with '.config('app.name').' about courses, payment or access.')
@section('content')
    @include('public.partials.seo', ['seoTitle' => 'Contact us', 'seoDescription' => 'Get in touch with '.config('app.name').' about courses, payment or access.', 'jsonLd' => [\App\Http\Controllers\Site\LandingViewData::organizationLd()]])
    <x-public.page-hero eyebrow="Contact" bn="যোগাযোগ" title="We would love to hear from you" highlight="hear from you" subtitle="Send a message and we will reply by email or phone." />
    <div class="container-page grid gap-10 py-14 lg:grid-cols-12">
        <div class="lg:col-span-5" data-reveal>
            <div>@include('public.partials.contact-details')</div>
        </div>
        <div class="lg:col-span-7" data-reveal>
            <form method="POST" action="{{ route('contact.store') }}" class="space-y-5 rounded-3xl border border-line bg-white p-6 shadow-lift sm:p-8" novalidate>
                @csrf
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
                <x-button type="submit" size="lg">Send message</x-button>
            </form>
        </div>
    </div>
@endsection
