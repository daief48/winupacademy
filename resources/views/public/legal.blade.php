@extends('layouts.app')
@section('title', $title)
@section('meta_description', $title.' for '.config('app.name').'.')
@section('content')
    @include('public.partials.seo', ['seoTitle' => $title, 'seoDescription' => $title.' for '.config('app.name').'.'])
    <x-public.page-hero eyebrow="Legal" :title="$title" />
    <div class="container-page max-w-4xl py-12">
        @unless ($reviewed)
            <x-alert type="warning" title="Draft" class="mt-5">This page is a plain-language draft and has not yet been reviewed by the owner or a legal adviser. It may change.</x-alert>
        @endunless
        <div class="prose-winup mt-6 rounded-3xl border border-line bg-white p-6 shadow-card sm:p-10">
            @if ($customHtml)
                {!! $customHtml !!}
            @else
                @include('public.legal.'.$key)
            @endif
        </div>
        <p class="mt-10 text-sm text-slate-600">Questions about this page? <a class="font-semibold text-brand-700 hover:underline" href="{{ route('contact') }}">Contact us</a>.</p>
    </div>
@endsection
