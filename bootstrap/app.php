<?php

use App\Http\Middleware\ApplyRedirects;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\ForceAppUrl;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'active' => EnsureUserIsActive::class,
        ]);

        // Only the APP_URL host is accepted (skipped by the framework in local/testing); links never use the request Host.
        $middleware->trustHosts(
            at: fn () => array_filter([($host = parse_url((string) config('app.url'), PHP_URL_HOST)) ? '^'.preg_quote($host).'$' : null]),
            subdomains: false,
        );
        $middleware->append(ForceAppUrl::class);

        // Apply admin-defined SEO redirects before routing, so even old URLs that no longer
        // match a route are caught (the middleware itself skips /admin, /api and non-GET requests).
        $middleware->prepend(ApplyRedirects::class);
        $middleware->web(append: [EnsureUserIsActive::class, SecurityHeaders::class]);

        // Guests hitting the admin area go to the dedicated admin login; everyone else to the student login.
        $middleware->redirectGuestsTo(fn (\Illuminate\Http\Request $r) => $r->is('admin') || $r->is('admin/*') ? route('admin.login') : route('login'));
        $middleware->redirectUsersTo(fn () => auth()->user()?->isAdmin() ? route('admin.dashboard') : route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
