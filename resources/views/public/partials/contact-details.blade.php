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
        <div class="{{ $card }}"><dt class="{{ $label }}">WhatsApp</dt><dd class="mt-1"><a class="inline-flex items-center gap-1.5 font-medium text-brand-700 hover:underline" href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 32 32" fill="currentColor" class="size-4" aria-hidden="true"><path d="M16.004 0h-.008C7.174 0 0 7.176 0 16c0 3.5 1.128 6.744 3.048 9.376L1.05 31.3l6.13-1.96A15.9 15.9 0 0 0 16.004 32C24.826 32 32 24.822 32 16S24.826 0 16.004 0zm9.31 22.588c-.386 1.09-1.918 1.994-3.14 2.258-.836.178-1.928.32-5.6-1.202-4.696-1.946-7.72-6.718-7.956-7.028-.226-.31-1.9-2.53-1.9-4.826 0-2.296 1.166-3.42 1.636-3.9.386-.396.84-.576 1.12-.576.14 0 .266.008.38.014.33.014.496.034.714.556.272.654.93 2.27 1.01 2.438.082.168.14.368.028.578-.104.218-.196.316-.36.508-.168.19-.326.336-.49.54-.15.182-.32.38-.138.69.18.31.806 1.33 1.73 2.154 1.192 1.062 2.186 1.39 2.53 1.534.256.106.562.082.75-.124.238-.264.53-.704.826-1.14.21-.31.476-.348.76-.24.288.104 1.826.86 2.138 1.016.312.156.52.232.596.362.076.13.076.746-.31 1.838z"/></svg>{{ $waDisplay }}</a></dd></div>
    @endif
    @if ($v('contact.hours'))
        <div class="{{ $card }}"><dt class="{{ $label }}">Working hours</dt><dd class="mt-1 whitespace-pre-line text-navy-900">{{ $v('contact.hours') }}</dd></div>
    @endif
    @if ($socials)
        <div class="{{ $card }} sm:col-span-2"><dt class="{{ $label }}">Follow us</dt>
            <dd class="mt-1 flex flex-wrap gap-x-5 gap-y-1">@foreach ($socials as $name => $url)<a class="font-medium text-brand-700 hover:underline" href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $name }}</a>@endforeach</dd></div>
    @endif
</dl>
