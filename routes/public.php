<?php

// OWNER: Agent A (public landing site). Names are a contract: other layouts link to them.

use App\Http\Controllers\Course\CoursePurchaseController;
use App\Http\Controllers\Course\TrackingController;
use App\Http\Controllers\Site\CourseController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\SeoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
Route::get('/courses/{course:slug}', [CourseController::class, 'show'])->name('courses.show');

// No-login course enrolment (name + phone + email, manual bKash/Nagad). The buyer gets a tracking
// number; the admin verifies the payment; a signed URL reaches the confirmation + receipt PDF.
Route::get('/courses/{course:slug}/enroll', [CoursePurchaseController::class, 'show'])->name('courses.enroll');
Route::post('/courses/{course:slug}/coupon', [CoursePurchaseController::class, 'coupon'])->middleware('throttle:20,1')->name('courses.coupon');
Route::post('/courses/{course:slug}/enroll', [CoursePurchaseController::class, 'store'])->middleware('throttle:manual-payment')->name('courses.enroll.store');
Route::get('/course-orders/{order:order_number}/confirmation', [CoursePurchaseController::class, 'done'])->middleware('signed')->name('courses.enroll.done');
Route::get('/course-orders/{order:order_number}/receipt', [CoursePurchaseController::class, 'receipt'])->middleware('signed')->name('courses.receipt');

// Order tracking: phone + tracking number -> status, amount, verification and receipt (no login).
Route::get('/track-order', [TrackingController::class, 'show'])->name('courses.tracking');
Route::post('/track-order', [TrackingController::class, 'lookup'])->middleware('throttle:10,1')->name('courses.tracking.lookup');

Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/refund-policy', [PageController::class, 'refundPolicy'])->name('refund-policy');

Route::post('/contact', [PageController::class, 'contactStore'])->middleware('throttle:5,10')->name('contact.store');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
