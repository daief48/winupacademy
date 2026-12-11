<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        $ip = fn (Request $r) => $r->ip();
        $who = fn (Request $r) => $r->user()?->id ?: $r->ip();

        // Names used by `throttle:<name>` in the route files. Tune the numbers here.
        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(5)->by(strtolower((string) $r->input('email')).'|'.$r->ip()),
            Limit::perMinute(20)->by($r->ip()),
        ]);
        RateLimiter::for('auth', fn (Request $r) => Limit::perMinute(10)->by($ip($r)));
        RateLimiter::for('password-reset', fn (Request $r) => Limit::perMinute(5)->by($ip($r)));
        RateLimiter::for('quiz-start', fn (Request $r) => Limit::perMinute(10)->by($who($r)));
        RateLimiter::for('quiz-answer', fn (Request $r) => Limit::perMinute(180)->by($who($r)));
        RateLimiter::for('quiz-submit', fn (Request $r) => Limit::perMinute(10)->by($who($r)));
        RateLimiter::for('checkout', fn (Request $r) => Limit::perMinute(10)->by($who($r)));
        RateLimiter::for('coupon', fn (Request $r) => Limit::perMinute(10)->by($who($r)));
        RateLimiter::for('manual-payment', fn (Request $r) => Limit::perMinute(5)->by($who($r)));
        RateLimiter::for('gateway-callback', fn (Request $r) => Limit::perMinute(60)->by($ip($r)));
    }
}
