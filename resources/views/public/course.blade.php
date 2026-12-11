@extends('layouts.app')
@section('title', $course->title)
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) ($course->subtitle ?: $course->description)), 160))
@section('content')
    @include('public.partials.seo', ['seoTitle' => $course->title, 'seoDescription' => $course->subtitle ?: $course->description, 'seoImage' => $course->thumbnail ? 'storage/'.$course->thumbnail : null])
    @include('public.landing', ['isHome' => false])
@endsection
