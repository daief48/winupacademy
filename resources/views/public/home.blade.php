@extends('layouts.app')
@section('title', \App\Models\Setting::get('site.name', config('app.name')).' - '.\App\Models\Setting::get('site.tagline', ''))
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) \App\Models\Setting::get('hero.subtitle', '')), 160))
@section('content')
    @include('public.partials.seo', ['seoTitle' => \App\Models\Setting::get('site.name', config('app.name')), 'seoDescription' => \App\Models\Setting::get('hero.subtitle')])
    @include('public.landing', ['isHome' => true])
@endsection
