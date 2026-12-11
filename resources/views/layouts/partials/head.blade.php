<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#1363DF">
@hasSection('meta_description')
    <meta name="description" content="@yield('meta_description')">
@endif
<title>@hasSection('title')@yield('title') | @endif{{ config('app.name') }}</title>
<link rel="icon" type="image/png" href="{{ asset('images/brand/logo.png') }}">
@vite(['resources/css/app.css', 'resources/js/app.js'])
@stack('head')
