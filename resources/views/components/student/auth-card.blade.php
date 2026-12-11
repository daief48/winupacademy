@props(['title', 'subtitle' => null])
<div class="container-page py-10 sm:py-16">
    <div class="mx-auto w-full max-w-md">
        <x-card>
            <h1 class="text-2xl font-bold text-navy-900">{{ $title }}</h1>
            @if ($subtitle)<p class="mt-1 text-sm text-slate-600">{{ $subtitle }}</p>@endif
            <div class="mt-5">
                <x-student.error-summary />
                {{ $slot }}
            </div>
        </x-card>
        @isset($below)<div class="mt-5 text-center text-sm text-slate-600">{{ $below }}</div>@endisset
    </div>
</div>
