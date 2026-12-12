<?php

// OWNER: Agent C (quiz engine). Names are a contract. {attempt} binds by uuid (QuizAttempt::getRouteKeyName).

use App\Http\Controllers\Quiz\AttemptController;
use App\Http\Controllers\Quiz\QuizController;
use Illuminate\Support\Facades\Route;

// Browsing the catalogue and quiz detail is public; taking a quiz requires an account.
Route::get('/quizzes', [QuizController::class, 'index'])->name('quizzes.index');
Route::get('/quizzes/{quiz:slug}', [QuizController::class, 'show'])->name('quizzes.show');
Route::get('/quizzes/{quiz:slug}/leaderboard', [QuizController::class, 'leaderboard'])->name('quizzes.leaderboard');

// Login required to start or work on an attempt (no guest attempts).
Route::middleware('auth')->group(function () {
    Route::post('/quizzes/{quiz:slug}/start', [AttemptController::class, 'start'])->middleware('throttle:quiz-start')->name('quizzes.start');

    Route::prefix('attempts/{attempt}')->group(function () {
        Route::get('/', [AttemptController::class, 'show'])->name('attempts.show');
        Route::put('/answer', [AttemptController::class, 'answer'])->middleware('throttle:quiz-answer')->name('attempts.answer');
        Route::post('/submit', [AttemptController::class, 'submit'])->middleware('throttle:quiz-submit')->name('attempts.submit');
        Route::get('/result', [AttemptController::class, 'result'])->name('attempts.result');
        Route::get('/review', [AttemptController::class, 'review'])->name('attempts.review');
    });
});
