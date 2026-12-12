{{-- Moves focus to the list of validation errors so keyboard and screen reader users notice them. --}}
@props(['bag' => 'default'])
@php $bagErrors = $errors->getBag($bag); @endphp
@if ($bagErrors->any())
    <div role="alert" tabindex="-1" x-data x-init="$el.focus()" class="mb-4 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 focus:outline-none">
        <p class="font-semibold">Please fix the following:</p>
        <ul class="mt-1 list-inside list-disc">
            @foreach ($bagErrors->all() as $message)<li>{{ $message }}</li>@endforeach
        </ul>
    </div>
@endif
