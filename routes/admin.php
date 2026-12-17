<?php

// OWNER: Agent E (admin panel). Names are a contract; all are prefixed `admin.`.
// Admin routes bind by numeric id, except attempts (uuid).

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AttemptController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EnrollmentController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\LandingController;
use App\Http\Controllers\Admin\LessonController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PdfCategoryController;
use App\Http\Controllers\Admin\PdfController;
use App\Http\Controllers\Admin\PricingController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\QuestionImportController;
use App\Http\Controllers\Admin\QuizBundleController;
use App\Http\Controllers\Admin\QuizController;
use App\Http\Controllers\Admin\RedirectController;
use App\Http\Controllers\Admin\SectionController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SitemapController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\ThemeController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

// Dedicated admin login, SEPARATE from the student /login. Guest-only (not behind auth/admin).
Route::middleware('guest')->prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AdminAuthController::class, 'create'])->name('login');
    Route::post('login', [AdminAuthController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

Route::middleware(['auth:admin', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('logout', [AdminAuthController::class, 'destroy'])->name('logout');

    // Live poll for the top-bar order/payment notifier (counts + latest ids; drives the alert sound).
    Route::get('notifications/poll', [NotificationController::class, 'poll'])->name('notifications.poll');

    // Pricing overview.
    Route::get('pricing', [PricingController::class, 'index'])->name('pricing.index');
    Route::patch('pricing/{course}', [PricingController::class, 'update'])->name('pricing.update');

    // Courses (pricing and discounts live on the course form) with nested modules and lessons.
    Route::resource('courses', CourseController::class)->except('show');
    Route::patch('courses/{course}/modules/reorder', [ModuleController::class, 'reorder'])->name('courses.modules.reorder');
    Route::patch('modules/{module}/lessons/reorder', [LessonController::class, 'reorder'])->name('modules.lessons.reorder');
    Route::resource('courses.modules', ModuleController::class)->shallow()->except('show');
    Route::resource('modules.lessons', LessonController::class)->shallow()->except('show');

    // Quizzes and questions (answer options are managed on the question form).
    Route::get('quizzes/{quiz}/questions/import', [QuestionImportController::class, 'create'])->name('quizzes.questions.import');
    Route::post('quizzes/{quiz}/questions/import', [QuestionImportController::class, 'store'])->name('quizzes.questions.import.store');
    Route::get('questions-import-template.csv', [QuestionImportController::class, 'template'])->name('questions.template');
    Route::patch('quizzes/{quiz}/questions/reorder', [QuestionController::class, 'reorder'])->name('quizzes.questions.reorder');
    Route::post('quizzes/{quiz}/questions/bulk', [QuestionController::class, 'storeBulk'])->name('quizzes.questions.bulk');
    Route::post('quizzes/{quiz}/questions/paste', [QuestionController::class, 'storePaste'])->name('quizzes.questions.paste');
    Route::resource('quizzes', QuizController::class)->except('show');
    Route::resource('bundles', QuizBundleController::class)->except('show');
    Route::resource('quizzes.questions', QuestionController::class)->shallow()->except('show');

    // PDF library: readable documents grouped in categories (some free, some paid).
    Route::resource('pdf-categories', PdfCategoryController::class)->parameters(['pdf-categories' => 'pdfCategory'])->except('show');
    // Bulk upload: several PDFs into one category at once (registered before the resource so the
    // literal "bulk" segment is not captured by pdfs/{pdf}).
    Route::get('pdfs/bulk', [PdfController::class, 'bulkCreate'])->name('pdfs.bulk');
    Route::post('pdfs/bulk', [PdfController::class, 'bulkStore'])->name('pdfs.bulk.store');
    Route::resource('pdfs', PdfController::class)->except('show');

    // Users and enrollments.
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('users/{user}/active', [UserController::class, 'toggleActive'])->name('users.active');
    Route::post('users/{user}/enrollments', [EnrollmentController::class, 'store'])->name('users.enrollments.store');
    Route::delete('enrollments/{enrollment}', [EnrollmentController::class, 'destroy'])->name('enrollments.destroy');

    // Orders and payments (approval of manual payments goes through EnrollmentService).
    Route::get('orders', fn () => redirect()->route('admin.orders.courses'))->name('orders.index');
    Route::get('orders/courses', [OrderController::class, 'index'])->name('orders.courses');
    Route::get('orders/quizzes', [OrderController::class, 'index'])->name('orders.quizzes');
    Route::get('orders/pdfs', [OrderController::class, 'index'])->name('orders.pdfs');
    Route::get('orders/export', [OrderController::class, 'export'])->name('orders.export');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order}/refund', [OrderController::class, 'refund'])->name('orders.refund');
    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
    Route::post('payments/{payment}/approve', [PaymentController::class, 'approve'])->name('payments.approve');
    Route::post('payments/{payment}/reject', [PaymentController::class, 'reject'])->name('payments.reject');

    Route::resource('coupons', CouponController::class)->except('show');

    // Landing content studio (page sections + live preview) and its collections.
    Route::get('landing', [LandingController::class, 'index'])->name('landing.index');
    Route::put('landing', [LandingController::class, 'update'])->name('landing.update');
    // Section visibility: turn each customer-page (home) section on or off.
    Route::get('sections', [SectionController::class, 'index'])->name('sections.index');
    Route::put('sections', [SectionController::class, 'update'])->name('sections.update');
    Route::resource('testimonials', TestimonialController::class)->except('show');
    Route::resource('faqs', FaqController::class)->except('show');

    // Contact form submissions.
    Route::get('messages', [ContactMessageController::class, 'index'])->name('messages.index');
    Route::patch('messages/{contact_message}/read', [ContactMessageController::class, 'toggleRead'])->name('messages.read');
    Route::delete('messages/{contact_message}', [ContactMessageController::class, 'destroy'])->name('messages.destroy');

    // Landing content, free-attempt limits and manual payment numbers (key/value settings).
    Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update');

    // SEO: site-wide meta and Open Graph (key/value settings, "seo" context).
    Route::get('seo', [SettingController::class, 'seo'])->name('seo.edit');
    Route::put('seo', [SettingController::class, 'updateSeo'])->name('seo.update');
    Route::get('seo/robots', [SettingController::class, 'robots'])->name('seo.robots');
    Route::put('seo/robots', [SettingController::class, 'updateRobots'])->name('seo.robots.update');

    // 301/302 redirects (applied on public requests by the ApplyRedirects middleware).
    Route::get('redirects', [RedirectController::class, 'index'])->name('redirects.index');
    Route::post('redirects', [RedirectController::class, 'store'])->name('redirects.store');
    Route::patch('redirects/{redirect}/toggle', [RedirectController::class, 'toggle'])->name('redirects.toggle');
    Route::delete('redirects/{redirect}', [RedirectController::class, 'destroy'])->name('redirects.destroy');

    // Sitemap: manage custom URLs on top of the auto-generated entries.
    Route::get('sitemap', [SitemapController::class, 'index'])->name('sitemap.index');
    Route::post('sitemap', [SitemapController::class, 'store'])->name('sitemap.store');
    Route::patch('sitemap/{sitemap_url}/toggle', [SitemapController::class, 'toggle'])->name('sitemap.toggle');
    Route::delete('sitemap/{sitemap_url}', [SitemapController::class, 'destroy'])->name('sitemap.destroy');

    // Tracking & pixels (key/value settings, "tracking" context).
    Route::get('tracking', [SettingController::class, 'tracking'])->name('tracking.edit');
    Route::put('tracking', [SettingController::class, 'updateTracking'])->name('tracking.update');

    // Theme colour: pick the runtime colour theme (recolours the whole site via CSS variables).
    Route::get('theme', [ThemeController::class, 'edit'])->name('theme.edit');
    Route::put('theme', [ThemeController::class, 'update'])->name('theme.update');

    // Attempts and analytics.
    Route::get('attempts', [AttemptController::class, 'index'])->name('attempts.index');
    Route::get('attempts/export', [AttemptController::class, 'export'])->name('attempts.export');
    Route::get('attempts/{attempt}', [AttemptController::class, 'show'])->name('attempts.show');
    Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics');
});
