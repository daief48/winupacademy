<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyRedirects
{
    /**
     * Paths an admin-defined redirect may never take over: the admin panel (a
     * redirect there could phish the login) and anything under the API.
     */
    public const PROTECTED_PATHS = ['admin', 'admin/*', 'api', 'api/*'];

    public function handle(Request $request, Closure $next): Response
    {
        // Only plain GET/HEAD page loads are redirected; never a form POST.
        if (! $request->isMethodSafe() || $request->is(...self::PROTECTED_PATHS)) {
            return $next($request);
        }

        $path = '/'.trim($request->path(), '/');
        $redirect = Redirect::map()[$path] ?? null;

        // A rule that points back at its own path would loop — skip it.
        if ($redirect && rtrim($redirect['to'], '/') !== $path) {
            $to = str_starts_with($redirect['to'], 'http') ? $redirect['to'] : url($redirect['to']);

            return redirect()->away($to, $redirect['code']);
        }

        return $next($request);
    }
}
