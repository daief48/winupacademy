@php
    $v = fn (string $k) => \App\Models\Setting::get($k);
    $socials = array_filter([
        'Facebook' => $v('social.facebook'), 'Instagram' => $v('social.instagram'), 'YouTube' => $v('social.youtube'),
        'LinkedIn' => $v('social.linkedin'), 'WhatsApp' => $v('social.whatsapp'),
    ], fn ($u) => is_string($u) && preg_match('#^https?://#i', $u));
    $card = 'lift rounded-2xl border border-line bg-white p-5 shadow-card';
    $label = 'text-xs font-bold tracking-widest text-slate-600 uppercase';
@endphp
<dl class="grid gap-4 sm:grid-cols-2">
    @if ($v('contact.address'))
        <div class="{{ $card }}"><dt class="{{ $label }}">Address</dt><dd class="mt-1 text-navy-900">{{ $v('contact.address') }}</dd></div>
    @endif
    @if ($v('contact.phone'))
        <div class="{{ $card }}"><dt class="{{ $label }}">Phone</dt><dd class="mt-1"><a class="font-medium text-brand-700 hover:underline" href="tel:{{ preg_replace('/[^+\d]/', '', $v('contact.phone')) }}">{{ $v('contact.phone') }}</a></dd></div>
    @endif
    @if ($v('contact.email'))
        <div class="{{ $card }}"><dt class="{{ $label }}">Email</dt><dd class="mt-1 break-all"><a class="font-medium text-brand-700 hover:underline" href="mailto:{{ $v('contact.email') }}">{{ $v('contact.email') }}</a></dd></div>
    @endif
    @if ($v('contact.hours'))
        <div class="{{ $card }}"><dt class="{{ $label }}">Working hours</dt><dd class="mt-1 whitespace-pre-line text-navy-900">{{ $v('contact.hours') }}</dd></div>
    @endif
    @if ($socials)
        <div class="{{ $card }} sm:col-span-2"><dt class="{{ $label }}">Follow us</dt>
            <dd class="mt-1 flex flex-wrap gap-x-5 gap-y-1">@foreach ($socials as $name => $url)<a class="font-medium text-brand-700 hover:underline" href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $name }}</a>@endforeach</dd></div>
    @endif
</dl>
