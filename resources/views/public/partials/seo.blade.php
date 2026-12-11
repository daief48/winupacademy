{{-- Per-page SEO. Usage: @include('public.partials.seo', ['seoTitle'=>..., 'seoDescription'=>..., 'seoImage'=>?, 'seoType'=>?, 'jsonLd'=>[...]]) --}}
@php
    $seoTitle = ($seoTitle ?? null) ?: config('app.name');
    $seoDescription = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) ($seoDescription ?? \App\Models\Setting::get('hero.subtitle', ''))))), 160);
    $seoImage = asset($seoImage ?? 'images/brand/logo.png');
    $seoUrl = url()->current();
@endphp
@push('head')
    <link rel="canonical" href="{{ $seoUrl }}">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:type" content="{{ $seoType ?? 'website' }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:url" content="{{ $seoUrl }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/logo.png') }}">
    @foreach (($jsonLd ?? []) as $ld)
        <script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endforeach
@endpush
