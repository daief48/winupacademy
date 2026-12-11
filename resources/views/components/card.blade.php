@props(['padding' => true, 'title' => null])
<div {{ $attributes->merge(['class' => 'rounded-2xl border border-slate-200/70 bg-white shadow-card']) }}>
    @if ($title || isset($header))
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
            <h2 class="text-base font-semibold text-navy-900">{{ $title }}</h2>
            {{ $header ?? '' }}
        </div>
    @endif
    <div @class(['p-5 sm:p-6' => $padding])>{{ $slot }}</div>
    @isset($footer)
        <div class="rounded-b-2xl border-t border-slate-100 bg-slate-50 px-5 py-3 sm:px-6">{{ $footer }}</div>
    @endisset
</div>
