<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class EmailVerificationPromptController extends Controller
{
    public function __invoke(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route($request->user()->isAdmin() ? 'admin.dashboard' : 'dashboard'));
        }

        return view('auth.verify-email');
    }
}
