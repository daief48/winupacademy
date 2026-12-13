<?php

// OWNER: Agent C (quiz engine). Names are a contract. {attempt} binds by uuid (QuizAttempt::getRouteKeyName).

use App\Http\Controllers\Quiz\AttemptController;
use App\Http\Controllers\Quiz\QuizBundlePurchaseController;
use App\Http\Controllers\Quiz\QuizController;
use App\Http\Controllers\Quiz\QuizPurchaseController;
use Illuminate\Support\Facades\Route;

// Browsing the catalogue and quiz detail is public.
Route::get('/quizzes', [QuizController::class, 'index'])->name('quizzes.index');
Route::get('/quizzes/{quiz:slug}', [QuizController::class, 'show'])->name('quizzes.show');
Route::get('/quizzes/{quiz:slug}/leaderboard', [QuizController::class, 'leaderboard'])->name('quizzes.leaderboard');

// Paid-quiz purchase (manual bKash/Nagad, NO login/verification): a guest creates an inactive account
// here, submits a TrxID, and the admin's approval activates the account and unlocks the quiz.
Route::get('/quizzes/{quiz:slug}/buy', [QuizPurchaseController::class, 'show'])->name('quizzes.buy');
Route::post('/quizzes/{quiz:slug}/buy', [QuizPurchaseController::class, 'store'])->middleware('throttle:manual-payment')->name('quizzes.buy.store');
Route::get('/quiz-orders/{order:order_number}', [QuizPurchaseController::class, 'pending'])->name('quizzes.buy.pending');

// Quiz bundle (package) purchase — same manual, no-login flow, but unlocks several quizzes at once.
Route::get('/quiz-packages/{bundle:slug}/buy', [QuizBundlePurchaseController::class, 'show'])->name('bundles.buy');
Route::post('/quiz-packages/{bundle:slug}/buy', [QuizBundlePurchaseController::class, 'store'])->middleware('throttle:manual-payment')->name('bundles.buy.store');

// Taking a quiz: FREE quizzes are open to guests after a name + phone gate (email optional); PAID
// quizzes need an entitlement (AccessService decides, so guests are turned away). Attempt actions are
// owner-gated by user id or the guest cookie token (AccessService::canAccessAttempt), hence no blanket
// auth middleware here.
Route::get('/quizzes/{quiz:slug}/start', [AttemptController::class, 'startForm'])->name('quizzes.start.form');
Route::post('/quizzes/{quiz:slug}/start', [AttemptController::class, 'start'])->middleware('throttle:quiz-start')->name('quizzes.start');

Route::prefix('attempts/{attempt}')->group(function () {
    Route::get('/', [AttemptController::class, 'show'])->name('attempts.show');
    Route::put('/answer', [AttemptController::class, 'answer'])->middleware('throttle:quiz-answer')->name('attempts.answer');
    Route::post('/submit', [AttemptController::class, 'submit'])->middleware('throttle:quiz-submit')->name('attempts.submit');
    Route::get('/result', [AttemptController::class, 'result'])->name('attempts.result');
    Route::get('/review', [AttemptController::class, 'review'])->name('attempts.review');
    Route::get('/pdf', [AttemptController::class, 'pdf'])->name('attempts.pdf');
});
