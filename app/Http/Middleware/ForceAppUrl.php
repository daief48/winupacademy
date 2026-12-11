<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Generated links (password reset, email verification, gateway callbacks, redirects) must never be built from
 * a client-controlled Host header. They always use APP_URL; only in local/testing may the request's own host
 * be used, and only when it is localhost / 127.0.0.1 / the APP_URL host (so artisan serve keeps working).
 */
class ForceAppUrl
{
    public function handle(Request $request, Closure $next): Response
    {
        $appUrl = rtrim((string) config('app.url'), '/');
        $parts = $appUrl !== '' ? parse_url($appUrl) : false;

        if (is_array($parts) && ! empty($parts['host'])) {
            $localHosts = ['localhost', '127.0.0.1', '[::1]', '::1', strtolower($parts['host'])];
            $useRequestHost = app()->environment('local', 'testing') && in_array(strtolower($request->getHost()), $localHosts, true);

            if (! $useRequestHost) {
                URL::forceRootUrl($appUrl);
            }
            if (($parts['scheme'] ?? '') === 'https') {
                URL::forceScheme('https');
            }
        }

        return $next($request);
    }
}
