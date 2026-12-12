{{-- Sticky save bar for admin forms: <x-admin.form-actions> buttons... </x-admin.form-actions>. Sits at the bottom of the viewport while the form is long. --}}
<div {{ $attributes->merge(['class' => 'admin-savebar sticky bottom-0 z-20 -mx-4 -mb-4 flex flex-wrap items-center gap-3 border-t border-line bg-white px-4 py-3 shadow-[0_-8px_24px_-16px_rgb(8_42_94/.25)] sm:-mx-6 sm:-mb-6 sm:px-6']) }}>
    {{ $slot }}
</div>
