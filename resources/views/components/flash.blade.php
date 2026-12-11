{{-- Renders session flashes: success, error, warning, info, status. Already included by every layout. --}}
@php
    $codes = [
        'verification-link-sent' => 'A new verification link has been sent to your email address.',
        'password-reset' => 'Your password has been reset.',
        'passwords.sent' => 'We have emailed your password reset link.',
        'profile-updated' => 'Your profile has been updated.',
        'password-updated' => 'Your password has been updated.',
    ];
    $flashes = [];
    foreach (['success' => 'success', 'error' => 'error', 'warning' => 'warning', 'info' => 'info', 'status' => 'success'] as $key => $type) {
        if (is_string($message = session($key)) && $message !== '') {
            $flashes[] = [$type, $codes[$message] ?? $message];
        }
    }
@endphp
@if ($flashes)
    <div class="space-y-3" aria-live="polite">
        @foreach ($flashes as [$type, $message])
            <x-alert :type="$type" dismissible>{{ $message }}</x-alert>
        @endforeach
    </div>
@endif
