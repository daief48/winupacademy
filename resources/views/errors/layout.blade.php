@extends('layouts.app')
@section('title', $heading)
@section('content')
    <div class="container-page grid min-h-[60vh] place-items-center py-16">
        <div class="max-w-lg text-center">
            <p class="text-6xl font-extrabold text-brand-600">{{ $code }}</p>
            <h1 class="mt-4 text-2xl font-bold text-navy-900 sm:text-3xl">{{ $heading }}</h1>
            <p class="mt-3 text-slate-600">{{ $message }}</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <x-button :href="route('home')">Back to home</x-button>
                <x-button :href="route('contact')" variant="outline">Contact us</x-button>
            </div>
        </div>
    </div>
@endsection
