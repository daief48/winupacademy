@php
    $v = fn (string $k) => \App\Models\Setting::get($k);
    $socials = array_filter([
        'Facebook' => $v('social.facebook'), 'Instagram' => $v('social.instagram'), 'YouTube' => $v('social.youtube'),
        'LinkedIn' => $v('social.linkedin'),
    ], fn ($u) => is_string($u) && preg_match('#^https?://#i', $u));

    // WhatsApp (same setting as the floating button): a full link is used as-is,
    // a plain number becomes a wa.me link (Bangladeshi 01xxxxxxxxx -> 8801xxxxxxxxx).
    $wa = trim((string) $v('social.whatsapp'));
    $waUrl = null;
    $waDisplay = $wa;
    if ($wa !== '') {
        if (\Illuminate\Support\Str::startsWith($wa, ['http://', 'https://'])) {
            $waUrl = $wa;
            $waDisplay = preg_replace('#^https?://(wa\.me/|api\.whatsapp\.com/send\?phone=)?#i', '', $wa) ?: $wa;
        } else {
            $digits = preg_replace('/\D+/', '', $wa);
            if ($digits !== null && strlen($digits) >= 10) {
                if (str_starts_with($digits, '00')) {
                    $digits = substr($digits, 2);
                }
                if (str_starts_with($digits, '0')) {
                    $digits = '88'.$digits;
                } elseif (strlen($digits) === 10 && $digits[0] === '1') {
                    $digits = '880'.$digits;
                }
                $waUrl = 'https://wa.me/'.$digits;
                $waDisplay = '+'.$digits;
            }
        }
    }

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
    @if ($waUrl)
        <div class="{{ $card }}"><dt class="{{ $label }}">WhatsApp</dt><dd class="mt-1"><a class="inline-flex items-center gap-1.5 font-medium text-brand-700 hover:underline" href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 448 512" fill="currentColor" class="size-4" aria-hidden="true"><path d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.2-157zM223.9 438.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.5-186.6 184.5zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/></svg>{{ $waDisplay }}</a></dd></div>
    @endif
    @if ($v('contact.hours'))
        <div class="{{ $card }}"><dt class="{{ $label }}">Working hours</dt><dd class="mt-1 whitespace-pre-line text-navy-900">{{ $v('contact.hours') }}</dd></div>
    @endif
    @if ($socials)
        <div class="{{ $card }} sm:col-span-2"><dt class="{{ $label }}">Follow us</dt>
            <dd class="mt-1 flex flex-wrap gap-x-5 gap-y-1">@foreach ($socials as $name => $url)<a class="font-medium text-brand-700 hover:underline" href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $name }}</a>@endforeach</dd></div>
    @endif
</dl>
