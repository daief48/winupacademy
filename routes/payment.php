<?php

// OWNER: Agent D (payments). Names are a contract. {order} binds by order_number.

use App\Http\Controllers\Payment\CallbackController;
use App\Http\Controllers\Payment\CheckoutController;
use App\Http\Controllers\Payment\ManualPaymentController;
use App\Http\Controllers\Payment\OrderController;
use App\Http\Controllers\Payment\SandboxController;
use App\Services\Payments\Gateways\SandboxGateway;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/checkout/{course:slug}', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/{course:slug}/coupon', [CheckoutController::class, 'applyCoupon'])->middleware('throttle:coupon')->name('checkout.coupon');
    Route::post('/checkout/{course:slug}', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');

    Route::prefix('orders/{order:order_number}')->group(function () {
        Route::get('/', [OrderController::class, 'show'])->name('orders.show');
        Route::get('/receipt', [OrderController::class, 'receipt'])->name('orders.receipt');
        Route::post('/pay', [OrderController::class, 'pay'])->middleware('throttle:checkout')->name('orders.pay');
        Route::post('/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
        // {method}: bkash | nagad
        Route::get('/manual/{method}', [ManualPaymentController::class, 'show'])->name('orders.manual.show');
        Route::post('/manual/{method}', [ManualPaymentController::class, 'store'])->middleware('throttle:manual-payment')->name('orders.manual.store');
    });

    // Local-only fake gateway. Controllers must additionally abort(404) outside local/testing.
    if (SandboxGateway::permitted()) {
        Route::get('/payment/sandbox/{payment}', [SandboxController::class, 'show'])->name('payment.sandbox.show');
        Route::post('/payment/sandbox/{payment}', [SandboxController::class, 'complete'])->name('payment.sandbox.complete');
    }
});

// Browser return (top-level GET, session cookie is sent): normal web group.
Route::get('/payment/bkash/callback', [CallbackController::class, 'bkash'])->middleware('throttle:gateway-callback')->name('payment.bkash.callback');
Route::get('/payment/nagad/callback', [CallbackController::class, 'nagad'])->middleware('throttle:gateway-callback')->name('payment.nagad.callback');

// SSLCommerz posts cross-site, so these routes run WITHOUT session/CSRF (otherwise the response would
// overwrite the buyer's session cookie and log them out). Verify the payment server-side with the
// gateway's validation API, then redirect (303) to orders.show. Never trust the POST body alone.
Route::withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, ValidateCsrfToken::class])
    ->middleware('throttle:gateway-callback')
    ->prefix('payment/sslcommerz')
    ->group(function () {
        Route::post('/success', [CallbackController::class, 'sslcommerzSuccess'])->name('payment.sslcommerz.success');
        Route::post('/fail', [CallbackController::class, 'sslcommerzFail'])->name('payment.sslcommerz.fail');
        Route::post('/cancel', [CallbackController::class, 'sslcommerzCancel'])->name('payment.sslcommerz.cancel');
        Route::post('/ipn', [CallbackController::class, 'sslcommerzIpn'])->name('payment.sslcommerz.ipn');
    });
