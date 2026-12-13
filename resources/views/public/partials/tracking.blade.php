{{--
    Marketing / analytics tags for the PUBLIC site. Included from layouts/partials/head
    before @stack('head'), so the head snippets land in <head>; the <noscript> fallbacks
    are pushed to the scripts stack (end of <body>).

    Never runs in the admin panel. Each tag loads only when the admin enabled it AND its id
    is set, and every id is re-validated here, so a bad value can never emit a broken tag.
--}}
@php
    if (request()->is('admin', 'admin/*')) {
        return;
    }

    $enabled = fn (string $flag, string $idKey, string $pattern) => (\App\Models\Setting::get($flag)
        && preg_match($pattern, $id = trim((string) \App\Models\Setting::get($idKey)))) ? $id : '';

    $gtmId = $enabled('tracking.gtm_enabled', 'tracking.gtm_id', '/^GTM-[A-Z0-9]+$/');
    $ga4Id = $enabled('tracking.ga4_enabled', 'tracking.ga4_id', '/^G-[A-Z0-9]+$/');
    $fbId = $enabled('tracking.fb_pixel_enabled', 'tracking.fb_pixel_id', '/^\d+$/');
    $ttId = $enabled('tracking.tiktok_enabled', 'tracking.tiktok_id', '/^[A-Z0-9]+$/i');
@endphp

@if ($gtmId || $ga4Id || $fbId || $ttId)
    @push('head')
        @if ($gtmId)
            {{-- Google Tag Manager --}}
            <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ $gtmId }}');</script>
        @endif
        @if ($ga4Id)
            {{-- Google Analytics 4 --}}
            <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4Id }}"></script>
            <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{{ $ga4Id }}');</script>
        @endif
        @if ($fbId)
            {{-- Meta (Facebook) Pixel --}}
            <script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','{{ $fbId }}');fbq('track','PageView');</script>
        @endif
        @if ($ttId)
            {{-- TikTok Pixel --}}
            <script>!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var o=d.createElement("script");o.type="text/javascript",o.async=!0,o.src=r+"?sdkid="+e+"&lib="+t;var a=d.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};ttq.load('{{ $ttId }}');ttq.page();}(window,document,'ttq');</script>
        @endif
    @endpush

    @if ($gtmId || $fbId)
        @push('scripts')
            @if ($gtmId)<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $gtmId }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>@endif
            @if ($fbId)<noscript><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id={{ $fbId }}&ev=PageView&noscript=1"></noscript>@endif
        @endpush
    @endif
@endif
