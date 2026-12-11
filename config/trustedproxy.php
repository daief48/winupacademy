<?php

// Read by Illuminate\Http\Middleware\TrustProxies. Default: trust no proxy.
// TRUSTED_PROXIES: comma-separated IPs/CIDRs of your reverse proxy / load balancer, or * to trust any caller
// (only safe when the app is reachable exclusively through a proxy that overwrites X-Forwarded-* headers).

$raw = trim((string) env('TRUSTED_PROXIES', ''));

return [
    'proxies' => $raw === '' ? null : ($raw === '*' || $raw === '**' ? $raw : array_values(array_filter(array_map('trim', explode(',', $raw))))),
];
