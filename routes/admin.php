<?php

// OWNER: Agent E (admin panel). Names are a contract; all are prefixed `admin.`.
// Admin routes bind by numeric id, except attempts (uuid).

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AttemptController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EnrollmentController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\LessonController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\QuizController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Courses (pricing and discounts live on the course form) with nested modules and lessons.
    Route::resource('courses', CourseController::class)->except('show');
    Route::resource('courses.modules', ModuleController::class)->shallow()->except('show');
    Route::resource('modules.lessons', LessonController::class)->shallow()->except('show');

    // Quizzes and questions (answer options are managed on the question form).
    Route::resource('quizzes', QuizController::class)->except('show');
    Route::resource('quizzes.questions', QuestionController::class)->shallow()->except('show');

    // Users and enrollments.
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('users/{user}/active', [UserController::class, 'toggleActive'])->name('users.active');
    Route::post('users/{user}/enrollments', [EnrollmentController::class, 'store'])->name('users.enrollments.store');
    Route::delete('enrollments/{enrollment}', [EnrollmentController::class, 'destroy'])->name('enrollments.destroy');

    // Orders and payments (approval of manual payments goes through EnrollmentService).
    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order}/refund', [OrderController::class, 'refund'])->name('orders.refund');
    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
    Route::post('payments/{payment}/approve', [PaymentController::class, 'approve'])->name('payments.approve');
    Route::post('payments/{payment}/reject', [PaymentController::class, 'reject'])->name('payments.reject');

    Route::resource('coupons', CouponController::class)->except('show');

    // Content.
    Route::resource('testimonials', TestimonialController::class)->except('show');
    Route::resource('faqs', FaqController::class)->except('show');

    // Landing content, free-attempt limits and manual payment numbers (key/value settings).
    Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update');

    // Attempts and analytics.
    Route::get('attempts', [AttemptController::class, 'index'])->name('attempts.index');
    Route::get('attempts/{attempt}', [AttemptController::class, 'show'])->name('attempts.show');
    Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics');
});
