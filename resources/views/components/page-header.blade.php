{{-- <x-page-header title="..." subtitle="..." eyebrow="..."> + optional <x-slot:actions>. --}}
@props(['title', 'subtitle' => null, 'eyebrow' => null])
<div {{ $attributes->merge(['class' => 'mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div>
        @if ($eyebrow)<p class="text-xs font-bold tracking-widest text-brand-700 uppercase">{{ $eyebrow }}</p>@endif
        <h1 class="text-2xl font-extrabold sm:text-3xl">{{ $title }}</h1>
        @if ($subtitle)<p class="mt-1 text-slate-600">{{ $subtitle }}</p>@endif
    </div>
    @isset($actions)<div class="flex flex-wrap gap-2">{{ $actions }}</div>@endisset
</div>
