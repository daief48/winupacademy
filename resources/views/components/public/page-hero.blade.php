{{-- Compact dark hero for inner public pages (pulls up under the floating navbar).
     <x-public.page-hero eyebrow bn title subtitle highlight>optional actions</x-public.page-hero> --}}
@props(['eyebrow' => null, 'bn' => null, 'title', 'subtitle' => null, 'highlight' => null])
@php
    $safe = e($title);
    if ($highlight && str_contains($title, $highlight)) {
        $safe = str_replace(e($highlight), '<span class="text-gradient-light">'.e($highlight).'</span>', $safe);
    }
@endphp
<section class="on-dark bg-aurora relative -mt-[4.5rem] overflow-hidden pt-[4.5rem] text-white">
    <x-aurora />
    <div class="container-page relative py-14 sm:py-20" data-reveal>
        @if ($eyebrow)
            <p class="inline-flex flex-wrap items-center gap-x-2 rounded-full bg-white/10 px-3 py-1 text-xs font-bold tracking-widest text-sky-glow uppercase ring-1 ring-white/15">{{ $eyebrow }}@if ($bn)<span lang="bn" class="tracking-normal normal-case">&middot; {{ $bn }}</span>@endif</p>
        @endif
        <h1 class="mt-4 max-w-3xl text-4xl leading-[1.08] font-extrabold text-white sm:text-5xl">{!! $safe !!}</h1>
        @if ($subtitle)<p class="mt-4 max-w-2xl text-base text-slate-300 sm:text-lg">{{ $subtitle }}</p>@endif
        @if (! $slot->isEmpty())<div class="mt-7 flex flex-wrap gap-3">{{ $slot }}</div>@endif
    </div>
    <div class="absolute inset-x-0 bottom-0 h-px bg-gradient-to-r from-transparent via-white/25 to-transparent"></div>
</section>
