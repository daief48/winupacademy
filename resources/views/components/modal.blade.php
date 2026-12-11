{{-- <x-modal name="confirm-delete" title="Delete?"> ... </x-modal>
     Open: <button x-on:click="$dispatch('open-modal', 'confirm-delete')">. Close: x-on:click="$dispatch('close-modal')". Focus is trapped while open. --}}
@props(['name', 'title' => null, 'maxWidth' => 'lg'])
@php $width = ['sm' => 'max-w-sm', 'md' => 'max-w-md', 'lg' => 'max-w-lg', 'xl' => 'max-w-2xl'][$maxWidth] ?? 'max-w-lg'; @endphp
<div x-data="{ show: false }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}') show = true"
    x-on:close-modal.window="show = false" x-on:keydown.escape.window="show = false"
    x-show="show" x-cloak class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center"
    role="dialog" aria-modal="true" @if ($title) aria-label="{{ $title }}" @endif>
    <div x-show="show" x-transition.opacity class="absolute inset-0 bg-navy-950/60 backdrop-blur-sm" x-on:click="show = false"></div>
    <div x-show="show" x-transition x-trap.noscroll.inert="show"
        class="relative w-full {{ $width }} rounded-3xl border border-white/60 bg-white p-6 shadow-pop">
        @if ($title)<h2 class="mb-3 text-lg font-extrabold text-navy-900">{{ $title }}</h2>@endif
        {{ $slot }}
    </div>
</div>
