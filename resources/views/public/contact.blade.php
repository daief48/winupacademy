@extends('layouts.app')
@section('title', 'Contact us')
@section('meta_description', 'Get in touch with '.config('app.name').' about courses, payment or access.')
@section('content')
    @include('public.partials.seo', ['seoTitle' => 'Contact us', 'seoDescription' => 'Get in touch with '.config('app.name').' about courses, payment or access.', 'jsonLd' => [\App\Http\Controllers\Site\LandingViewData::organizationLd()]])
    <div class="container-page grid gap-10 py-12 lg:grid-cols-12">
        <div class="lg:col-span-5" data-reveal>
            <x-public.section-heading eyebrow="Contact" bn="যোগাযোগ" title="We would love to hear from you" subtitle="Send a message and we will reply by email or phone." />
            <div class="mt-6">@include('public.partials.contact-details')</div>
        </div>
        <div class="lg:col-span-7" data-reveal>
            <form method="POST" action="{{ route('contact.store') }}" class="space-y-5 rounded-2xl bg-white p-6 shadow-card ring-1 ring-slate-100" novalidate>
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
