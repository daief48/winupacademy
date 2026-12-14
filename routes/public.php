<?php

// OWNER: Agent A (public landing site). Names are a contract: other layouts link to them.

use App\Http\Controllers\Course\CoursePurchaseController;
use App\Http\Controllers\Course\TrackingController;
use App\Http\Controllers\Pdf\PdfLibraryController;
use App\Http\Controllers\Pdf\PdfPurchaseController;
use App\Http\Controllers\Site\CourseController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\SeoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
Route::get('/courses/{course:slug}', [CourseController::class, 'show'])->name('courses.show');

// PDF library: browse categories and read documents in-browser (view-only, never downloadable).
// Free documents open to everyone; paid ones use the same manual-payment, no-login flow as a paid quiz.
Route::get('/pdfs', [PdfLibraryController::class, 'index'])->name('pdfs.index');
Route::get('/pdfs/category/{category:slug}', [PdfLibraryController::class, 'category'])->name('pdfs.category');
Route::get('/pdfs/{pdf:slug}/buy', [PdfPurchaseController::class, 'show'])->name('pdfs.buy');
Route::post('/pdfs/{pdf:slug}/buy', [PdfPurchaseController::class, 'store'])->middleware('throttle:manual-payment')->name('pdfs.buy.store');
Route::get('/pdfs/{pdf:slug}/read', [PdfLibraryController::class, 'read'])->name('pdfs.read');
Route::get('/pdfs/{pdf:slug}/stream', [PdfLibraryController::class, 'stream'])->name('pdfs.stream');
Route::get('/pdfs/{pdf:slug}', [PdfLibraryController::class, 'show'])->name('pdfs.show');
Route::get('/pdf-orders/{order:order_number}', [PdfPurchaseController::class, 'pending'])->name('pdfs.buy.pending');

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
