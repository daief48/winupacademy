<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\PasswordUpdateRequest;
use App\Http\Requests\Student\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $user->fill(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null]);
        $emailChanged = $user->isDirty('email');

        if ($emailChanged) {
            $user->forceFill(['email_verified_at' => null]);
        }
        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();

            return redirect()->route('verification.notice')
                ->with('info', 'Your email was changed. Please verify the new address with the link we sent.');
        }

        return redirect()->route('profile.edit')->with('success', 'profile-updated');
    }

    public function updatePassword(PasswordUpdateRequest $request): RedirectResponse
    {
        $request->user()->forceFill(['password' => $request->validated('password'), 'remember_token' => \Illuminate\Support\Str::random(60)])->save();
        \App\Support\UserSessions::endOthers($request->user(), $request->session()->getId());

        return redirect()->route('profile.edit')->with('success', 'password-updated');
    }
}
