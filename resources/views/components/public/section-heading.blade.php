@props(['eyebrow' => null, 'bn' => null, 'title', 'subtitle' => null, 'center' => false])
<div {{ $attributes->merge(['class' => ($center ? 'mx-auto text-center ' : '').'max-w-2xl']) }} data-reveal>
    @if ($eyebrow)
        <p class="text-sm font-semibold tracking-wide text-brand-600 uppercase">{{ $eyebrow }}@if ($bn) <span lang="bn" class="ml-1 normal-case">&middot; {{ $bn }}</span>@endif</p>
    @endif
    <h2 class="mt-2 text-2xl font-bold tracking-tight text-navy-900 sm:text-3xl">{{ $title }}</h2>
    @if ($subtitle)<p class="mt-3 text-base text-slate-600 sm:text-lg">{{ $subtitle }}</p>@endif
</div>
