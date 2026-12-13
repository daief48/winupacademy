<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Dedicated, separate login for the admin control panel (GET/POST /admin/login).
 * Same security as the student login, PLUS an admin-role gate: a valid but
 * non-admin account is signed straight back out and shown the same generic error.
 */
class AdminAuthController extends Controller
{
    public function create()
    {
        // Already signed into the panel on this browser: skip the form.
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = [
            'email' => strtolower(trim($request->validated('email'))),
            'password' => $request->validated('password'),
            'is_active' => true,
        ];

        // One generic message for unknown email, wrong password, disabled account, and non-admin.
        $generic = fn () => throw ValidationException::withMessages([
            'email' => 'These credentials do not match our records.',
        ]);

        // The admin guard is SEPARATE from the customer 'web' guard: signing in here does not sign the
        // same browser into the customer site.
        if (! Auth::guard('admin')->attempt($credentials, $request->boolean('remember'))) {
            $generic();
        }

        // Admin-only gate: a valid but non-admin account must never reach the panel,
        // and must not learn that the account exists / is non-admin.
        if (! Auth::guard('admin')->user()->isAdmin()) {
            Auth::guard('admin')->logout();
            $request->session()->regenerateToken();
            $generic();
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        // Only invalidate the session if no customer is signed in on this browser, so a logged-in
        // customer is not knocked out when the admin logs out.
        if (! Auth::guard('web')->check()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        } else {
            $request->session()->regenerateToken();
        }

        return redirect()->route('admin.login');
    }
}
