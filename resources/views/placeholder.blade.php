@extends($layout ?? 'layouts.app')
@section('title', $title)
@section('heading', $title)

@section('content')
    <div class="container-page py-16">
        <x-card class="mx-auto max-w-xl text-center">
            <x-badge variant="warning">Placeholder</x-badge>
            <h1 class="mt-3 text-2xl">{{ $title }}</h1>
            <p class="mt-2 text-sm text-slate-600">
                This page is a foundation stub owned by <strong>Agent {{ $owner }}</strong>. Route:
                <code class="rounded bg-slate-100 px-1.5 py-0.5">{{ request()->route()?->getName() }}</code>
            </p>
        </x-card>
    </div>
@endsection
