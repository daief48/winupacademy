@extends('layouts.app')
@section('title', $heading)
@section('main_class', 'flex-1')
@section('content')
    <section class="on-dark bg-aurora relative -mt-[4.5rem] grid min-h-[80vh] place-items-center overflow-hidden px-4 pt-[4.5rem] text-white">
        <x-aurora />
        <div class="relative max-w-lg py-16 text-center" data-reveal>
            <p class="text-gradient-light text-8xl font-extrabold tracking-tighter sm:text-9xl">{{ $code }}</p>
            <h1 class="mt-4 text-3xl font-extrabold text-white sm:text-4xl">{{ $heading }}</h1>
            <p class="mt-3 text-lg text-slate-300">{{ $message }}</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <x-button :href="route('home')" variant="amber" size="lg">Back to home</x-button>
                <x-button :href="route('contact')" variant="glass" size="lg">Contact us</x-button>
            </div>
        </div>
    </section>
@endsection
