@extends('layouts.app')
@section('title', 'Frequently asked questions')
@section('meta_description', 'Answers to common questions about courses, quizzes, payment and access.')
@section('content')
    @include('public.partials.seo', [
        'seoTitle' => 'Frequently asked questions',
        'seoDescription' => 'Answers to common questions about courses, quizzes, payment and access.',
        'jsonLd' => array_values(array_filter([\App\Http\Controllers\Site\LandingViewData::faqLd($faqs)])),
    ])
    <x-public.page-hero eyebrow="FAQ" bn="সাধারণ জিজ্ঞাসা" title="Frequently asked questions" highlight="questions" subtitle="Payment, access, quizzes and refunds, answered." />
    <div class="container-page py-14">
        <div class="mx-auto max-w-3xl space-y-3">
            @forelse ($faqs as $faq)
                @include('public.partials.faq-item', ['faq' => $faq])
            @empty
                <p class="rounded-2xl bg-white p-6 text-center text-slate-600 ring-1 ring-slate-100">No questions have been published yet.</p>
            @endforelse
        </div>
        <p class="mt-8 text-center text-slate-600">Still need help? <a class="font-bold text-brand-700 hover:underline" href="{{ route('contact') }}">Contact us</a>.</p>
    </div>
@endsection
