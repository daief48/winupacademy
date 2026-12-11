@props(['title', 'description' => null, 'icon' => 'book'])
<div {{ $attributes->merge(['class' => 'rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center']) }}>
    <span class="mx-auto grid size-12 place-items-center rounded-full bg-brand-50 text-brand-600"><x-icon :name="$icon" class="size-6" /></span>
    <h3 class="mt-4 text-base font-semibold text-navy-900">{{ $title }}</h3>
    @if ($description)<p class="mx-auto mt-1 max-w-md text-sm text-slate-600">{{ $description }}</p>@endif
    @if (! $slot->isEmpty())<div class="mt-5">{{ $slot }}</div>@endif
</div>
