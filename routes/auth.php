<?php

// OWNER: Agent B (auth, paid-quiz login, lessons). Names are a contract.

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Student\MyQuizzesController;
use Illuminate\Support\Facades\Route;

// Public registration, password reset and email verification have been removed: free quizzes open
// after a name/phone gate (no account), and paid-quiz accounts are created — inactive — by the
// purchase flow and activated by the admin. Only login/logout remain of the student auth surface.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // "My quizzes": the buyer's purchased quizzes + recent attempts (replaces the student dashboard).
    Route::get('/dashboard', [MyQuizzesController::class, 'index'])->name('dashboard');
});

// The in-site lesson viewer has been removed: a course's details live on its public detail page
// (courses.show) and course delivery is handled off-site. No /learn lesson reader.
