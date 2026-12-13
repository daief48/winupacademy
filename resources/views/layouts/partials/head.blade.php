<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#082A5E">
@php
    // Site-wide SEO defaults, editable at admin → SEO.
    $seoDefaultTitle = (string) \App\Models\Setting::get('seo.title', '');
    $seoDefaultDescription = (string) \App\Models\Setting::get('seo.description', '');
    $seoKeywords = (string) \App\Models\Setting::get('seo.keywords', '');
    $seoVerification = (string) \App\Models\Setting::get('seo.gsc_verification', '');
@endphp
@hasSection('meta_description')
    <meta name="description" content="@yield('meta_description')">
@elseif ($seoDefaultDescription !== '')
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($seoDefaultDescription), 300) }}">
@endif
@if ($seoKeywords !== '')<meta name="keywords" content="{{ $seoKeywords }}">@endif
@if ($seoVerification !== '')<meta name="google-site-verification" content="{{ $seoVerification }}">@endif
<title>@hasSection('title')@yield('title') | {{ config('app.name') }}@else{{ $seoDefaultTitle ?: config('app.name') }}@endif</title>
@php $brandFavicon = \App\Support\Brand::favicon(); $brandFaviconType = \App\Support\Brand::faviconType(); @endphp
<link rel="icon" href="{{ $brandFavicon }}"@if ($brandFaviconType) type="{{ $brandFaviconType }}"@endif>
@vite(['resources/css/app.css', 'resources/js/app.js'])
@include('public.partials.tracking')
@stack('head')
