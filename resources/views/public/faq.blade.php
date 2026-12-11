@extends('layouts.app')
@section('title', 'Frequently asked questions')
@section('meta_description', 'Answers to common questions about courses, quizzes, payment and access.')
@section('content')
    @include('public.partials.seo', [
        'seoTitle' => 'Frequently asked questions',
        'seoDescription' => 'Answers to common questions about courses, quizzes, payment and access.',
        'jsonLd' => array_values(array_filter([\App\Http\Controllers\Site\LandingViewData::faqLd($faqs)])),
    ])
    <div class="container-page py-12">
        <x-public.section-heading center eyebrow="FAQ" bn="সাধারণ জিজ্ঞাসা" title="Frequently asked questions" />
        <div class="mx-auto mt-8 max-w-3xl space-y-3">
            @forelse ($faqs as $faq)
                @include('public.partials.faq-item', ['faq' => $faq])
            @empty
                <p class="rounded-xl bg-white p-6 text-center text-slate-600 ring-1 ring-slate-100">No questions have been published yet.</p>
            @endforelse
        </div>
        <p class="mt-8 text-center text-slate-600">Still need help? <a class="font-semibold text-brand-700 hover:underline" href="{{ route('contact') }}">Contact us</a>.</p>
    </div>
@endsection
