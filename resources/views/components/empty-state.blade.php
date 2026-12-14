@props(['title', 'description' => null, 'icon' => 'book'])
<div {{ $attributes->merge(['class' => 'rounded-3xl border border-dashed border-brand-200 bg-white/70 px-6 py-14 text-center']) }}>
    <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-gradient-to-br from-brand-50 to-accent-soft text-brand-600 shadow-sm ring-1 ring-brand-100"><x-icon :name="$icon" class="size-7" /></span>
    <h3 class="mt-4 text-base font-bold text-navy-900">{{ $title }}</h3>
    @if ($description)<p class="mx-auto mt-1 max-w-md text-sm text-slate-600">{{ $description }}</p>@endif
    @if (! $slot->isEmpty())<div class="mt-5">{{ $slot }}</div>@endif
</div>
