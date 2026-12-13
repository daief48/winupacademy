<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Student\SafeRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    public function create(Request $request)
    {
        SafeRedirect::rememberFrom($request);

        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $email = strtolower(trim($request->validated('email')));
        $password = $request->validated('password');

        if (! Auth::attempt(['email' => $email, 'password' => $password, 'is_active' => true], $request->boolean('remember'))) {
            // Correct credentials on a still-inactive account (payment not yet approved) get a clear message;
            // everything else gets one generic message (unknown email, wrong password).
            $pending = \App\Models\User::query()->where('email', $email)->where('is_active', false)->first();
            if ($pending && \Illuminate\Support\Facades\Hash::check($password, $pending->password)) {
                throw ValidationException::withMessages([
                    'email' => 'Your account is waiting for admin approval of your payment. You can sign in once it is approved.',
                ]);
            }

            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        $request->session()->regenerate();
        SafeRedirect::rememberFrom($request);

        $default = $request->user()->isAdmin() ? route('admin.dashboard') : route('dashboard');

        return redirect()->intended($default);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
