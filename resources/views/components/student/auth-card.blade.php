@props(['title', 'subtitle' => null])
@php
    $points = [
        ['question', 'Free practice quizzes', 'Try a quiz in minutes, no payment needed.'],
        ['check', 'Answers with explanations', 'Premium review shows what was right and why.'],
        ['chart', 'Progress you can see', 'Quiz history, topic analysis and lesson tracking.'],
    ];
@endphp
<div class="lg:-mt-[4.5rem] lg:grid lg:min-h-screen lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
    {{-- Brand panel (desktop) --}}
    <aside class="on-dark bg-aurora relative hidden overflow-hidden text-white lg:flex lg:flex-col lg:justify-center lg:px-12 lg:pt-[7.5rem] lg:pb-16 xl:px-16" aria-label="Why {{ config('app.name') }}">
        <x-aurora :grid="true" :blobs="true" :noise="true" />
        <div class="relative max-w-md">
            <img src="{{ asset('images/brand/logo.png') }}" alt="" class="h-10 w-auto rounded-xl bg-white px-3 py-1.5 shadow-pop" width="137" height="40">
            <p class="mt-8 text-sm font-bold tracking-widest text-sky-glow uppercase">{{ config('app.name') }}</p>
            <p class="mt-3 text-4xl leading-tight font-extrabold text-white xl:text-5xl">Learn it. <span class="text-gradient-light">Practise it.</span> Pass it.</p>
            <ul class="mt-10 space-y-5" role="list">
                @foreach ($points as [$icon, $head, $text])
                    <li class="flex items-start gap-4">
                        <x-icon-tile :name="$icon" tone="glass" />
                        <div><p class="font-bold text-white">{{ $head }}</p><p class="mt-0.5 text-sm text-slate-300">{{ $text }}</p></div>
                    </li>
                @endforeach
            </ul>
        </div>
    </aside>

    {{-- Form side --}}
    <div class="flex items-start justify-center px-4 py-8 sm:px-6 sm:py-12 lg:items-center lg:pt-[7rem] lg:pb-16">
        <div class="w-full max-w-md">
            <div class="rounded-3xl border border-line bg-white p-6 shadow-lift sm:p-8">
                <span class="mb-4 inline-grid size-11 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-glow lg:hidden" aria-hidden="true"><x-icon name="academic" class="size-6" /></span>
                <h1 class="text-2xl font-extrabold text-navy-900 sm:text-3xl">{{ $title }}</h1>
                @if ($subtitle)<p class="mt-2 text-sm text-slate-600">{{ $subtitle }}</p>@endif
                <div class="mt-6">
                    <x-student.error-summary />
                    {{ $slot }}
                </div>
            </div>
            @isset($below)<div class="mt-6 text-center text-sm text-slate-600">{{ $below }}</div>@endisset
        </div>
    </div>
</div>
