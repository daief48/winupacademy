{{-- <x-public.section-heading eyebrow bn title subtitle center dark highlight="word(s) of the title to render as gradient" />
     dark = for navy sections. highlight must be a substring of title (ignored otherwise). --}}
@props(['eyebrow' => null, 'bn' => null, 'title', 'subtitle' => null, 'center' => false, 'dark' => false, 'highlight' => null])
@php
    $safe = e($title);
    if ($highlight && str_contains($title, $highlight)) {
        $safe = str_replace(e($highlight), '<span class="'.($dark ? 'text-gradient-light' : 'text-gradient').'">'.e($highlight).'</span>', $safe);
    }
@endphp
<div {{ $attributes->merge(['class' => ($center ? 'mx-auto text-center ' : '').'max-w-2xl']) }} data-reveal>
    @if ($eyebrow)
        <p class="inline-flex flex-wrap items-center gap-x-2 rounded-full px-3 py-1 text-xs font-bold tracking-widest uppercase {{ $dark ? 'bg-white/10 text-sky-glow ring-1 ring-white/15' : 'bg-brand-50 text-brand-700 ring-1 ring-brand-100' }}">{{ $eyebrow }}@if ($bn)<span lang="bn" class="tracking-normal normal-case">&middot; {{ $bn }}</span>@endif</p>
    @endif
    <h2 class="mt-4 text-3xl leading-[1.12] font-extrabold sm:text-4xl lg:text-[2.75rem] {{ $dark ? 'text-white' : 'text-navy-900' }}">{!! $safe !!}</h2>
    @if ($subtitle)<p class="mt-4 text-base leading-relaxed sm:text-lg {{ $dark ? 'text-slate-300' : 'text-slate-600' }}">{{ $subtitle }}</p>@endif
</div>
