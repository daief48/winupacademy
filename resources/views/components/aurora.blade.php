{{-- Decorative dark-hero backdrop. Put inside a `relative overflow-hidden` parent that has class `on-dark bg-aurora`.
     <x-aurora /> or <x-aurora :grid="false" :blobs="false" />. aria-hidden, no layout impact. --}}
@props(['grid' => true, 'blobs' => true, 'noise' => true])
<div class="pointer-events-none absolute inset-0 -z-0 overflow-hidden" aria-hidden="true">
    @if ($grid)<div class="bg-grid absolute inset-0"></div>@endif
    @if ($blobs)
        <div data-parallax="0.06" class="absolute -top-32 -right-24 size-[28rem] rounded-full bg-cyan-400/25 blur-3xl"><div class="size-full animate-aurora rounded-full bg-cyan-300/20"></div></div>
        <div data-parallax="-0.05" class="absolute -bottom-40 -left-24 size-[30rem] rounded-full bg-accent/30 blur-3xl"><div class="size-full animate-aurora rounded-full bg-accent/20 [animation-delay:-6s]"></div></div>
    @endif
    @if ($noise)<div class="bg-noise absolute inset-0"></div>@endif
</div>
