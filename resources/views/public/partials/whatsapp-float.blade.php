{{--
  Floating WhatsApp button (bottom-right). Shows only when the admin has set a WhatsApp number or
  link in Site settings → "WhatsApp link or number" (social.whatsapp). A full http(s) link is used
  as-is (e.g. a wa.me or chat link); a plain number is turned into a wa.me link, normalising a
  Bangladeshi 01xxxxxxxxx to international 8801xxxxxxxxx.
--}}
@php
    $wa = trim((string) \App\Models\Setting::get('social.whatsapp', ''));
    $waUrl = null;
    if ($wa !== '') {
        if (\Illuminate\Support\Str::startsWith($wa, ['http://', 'https://'])) {
            $waUrl = $wa;
        } else {
            $digits = preg_replace('/\D+/', '', $wa);
            if ($digits !== null && strlen($digits) >= 10) {
                if (str_starts_with($digits, '00')) {
                    $digits = substr($digits, 2);
                }
                if (str_starts_with($digits, '0')) {
                    $digits = '88'.$digits;                 // 01712345678 -> 8801712345678
                } elseif (strlen($digits) === 10 && $digits[0] === '1') {
                    $digits = '880'.$digits;                // 1712345678 -> 8801712345678
                }
                $waUrl = 'https://wa.me/'.$digits;
            }
        }
    }
@endphp
@if ($waUrl)
    <a href="{{ $waUrl }}" target="_blank" rel="noopener"
       aria-label="Chat with us on WhatsApp"
       class="group fixed bottom-5 right-5 z-50 grid size-14 place-items-center rounded-full text-white shadow-pop ring-1 ring-black/5 transition hover:scale-105 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:bottom-6 sm:right-6"
       style="background-color:#25D366">
        <span class="absolute inline-flex size-full animate-ping rounded-full opacity-40 group-hover:opacity-60" style="background-color:#25D366"></span>
        <svg viewBox="0 0 32 32" fill="currentColor" class="relative size-7" aria-hidden="true">
            <path d="M16.004 0h-.008C7.174 0 0 7.176 0 16c0 3.5 1.128 6.744 3.048 9.376L1.05 31.3l6.13-1.96A15.9 15.9 0 0 0 16.004 32C24.826 32 32 24.822 32 16S24.826 0 16.004 0zm9.31 22.588c-.386 1.09-1.918 1.994-3.14 2.258-.836.178-1.928.32-5.6-1.202-4.696-1.946-7.72-6.718-7.956-7.028-.226-.31-1.9-2.53-1.9-4.826 0-2.296 1.166-3.42 1.636-3.9.386-.396.84-.576 1.12-.576.14 0 .266.008.38.014.33.014.496.034.714.556.272.654.93 2.27 1.01 2.438.082.168.14.368.028.578-.104.218-.196.316-.36.508-.168.19-.326.336-.49.54-.15.182-.32.38-.138.69.18.31.806 1.33 1.73 2.154 1.192 1.062 2.186 1.39 2.53 1.534.256.106.562.082.75-.124.238-.264.53-.704.826-1.14.21-.31.476-.348.76-.24.288.104 1.826.86 2.138 1.016.312.156.52.232.596.362.076.13.076.746-.31 1.838z"/>
        </svg>
    </a>
@endif
