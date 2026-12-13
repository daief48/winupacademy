{{-- Per-page SEO. Usage: @include('public.partials.seo', ['seoTitle'=>..., 'seoDescription'=>..., 'seoImage'=>?, 'seoType'=>?, 'jsonLd'=>[...]]) --}}
@php
    // Site-wide SEO fallbacks (admin → SEO) fill in anything the page did not pass.
    $seoTitle = ($seoTitle ?? null) ?: (\App\Models\Setting::get('seo.title') ?: config('app.name'));
    $seoDescription = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) ($seoDescription ?? (\App\Models\Setting::get('seo.description') ?: \App\Models\Setting::get('hero.subtitle', '')))))), 160);
    $seoImage = isset($seoImage) ? asset($seoImage) : (\App\Models\Setting::get('seo.og_image') ? asset(\App\Models\Setting::get('seo.og_image')) : \App\Support\Brand::logo());
    $seoOgTitle = \App\Models\Setting::get('seo.og_title') ?: $seoTitle;
    $seoOgDescription = \App\Models\Setting::get('seo.og_description') ?: $seoDescription;
    $seoUrl = url()->current();
@endphp
@push('head')
    <link rel="canonical" href="{{ $seoUrl }}">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:type" content="{{ $seoType ?? 'website' }}">
    <meta property="og:title" content="{{ $seoOgTitle }}">
    <meta property="og:description" content="{{ $seoOgDescription }}">
    <meta property="og:url" content="{{ $seoUrl }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $seoOgTitle }}">
    <meta name="twitter:description" content="{{ $seoOgDescription }}">
    <link rel="apple-touch-icon" href="{{ \App\Support\Brand::favicon() }}">
    @foreach (($jsonLd ?? []) as $ld)
        <script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endforeach
@endpush
