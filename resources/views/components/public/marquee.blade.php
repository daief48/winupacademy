{{-- Auto-scrolling strip. Pass the items as <li>s in the slot; duplicated 4x (copies aria-hidden/inert) so the loop is seamless even for few items.
     Pauses on hover/focus; static + scrollable under prefers-reduced-motion. --}}
<div {{ $attributes->merge(['class' => 'marquee']) }}>
    <div class="marquee-track">
        <ul class="flex shrink-0 items-center gap-x-14 pr-14">{{ $slot }}</ul>
        @for ($i = 0; $i < 3; $i++)
            <ul class="flex shrink-0 items-center gap-x-14 pr-14" aria-hidden="true" inert>{{ $slot }}</ul>
        @endfor
    </div>
</div>
