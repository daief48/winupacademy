<?php

// OWNER: Agent D. Gateway credentials come from .env only (never hard-code or log them).
// A gateway is offered at checkout only when its required credentials are present.

return [

    'currency' => 'BDT',

    'manual' => [
        'enabled' => (bool) env('PAYMENT_MANUAL_ENABLED', true),
    ],

    // Simulated gateway. Additionally hard-restricted to APP_ENV local/testing in code.
    'sandbox' => [
        'enabled' => (bool) env('PAYMENT_SANDBOX_ENABLED', true),
    ],

    // bKash Tokenized Checkout. BASE_URL includes the version segment, e.g.
    // sandbox:    https://tokenized.sandbox.bka.sh/v1.2.0-beta
    // production: https://tokenized.pay.bka.sh/v1.2.0-beta
    'bkash' => [
        'base_url' => env('BKASH_BASE_URL', 'https://tokenized.sandbox.bka.sh/v1.2.0-beta'),
        'app_key' => env('BKASH_APP_KEY'),
        'app_secret' => env('BKASH_APP_SECRET'),
        'username' => env('BKASH_USERNAME'),
        'password' => env('BKASH_PASSWORD'),
    ],

    // Nagad PG. Keys may be a file path (absolute, or relative to storage/app/private) or the PEM / bare base64 text.
    // sandbox: http://sandbox.mynagad.com:10080/remote-payment-gateway-1.0  production: https://api.mynagad.com
    'nagad' => [
        'base_url' => env('NAGAD_BASE_URL'),
        'merchant_id' => env('NAGAD_MERCHANT_ID'),
        'merchant_number' => env('NAGAD_MERCHANT_NUMBER'),
        'public_key' => env('NAGAD_PUBLIC_KEY'),   // Nagad's public key (verifies/encrypts)
        'private_key' => env('NAGAD_PRIVATE_KEY'), // merchant private key (signs/decrypts)
    ],

    'sslcommerz' => [
        'store_id' => env('SSLCOMMERZ_STORE_ID'),
        'store_password' => env('SSLCOMMERZ_STORE_PASSWORD'),
        'sandbox' => (bool) env('SSLCOMMERZ_SANDBOX', true),
    ],

    'http' => ['timeout' => 20],
];
