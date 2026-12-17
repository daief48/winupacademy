<?php

namespace App\Http\Controllers\Admin;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;

/**
 * Lightweight live poll for the admin top-bar notifier. Returns the actionable pending-payment count
 * (shown as a live badge) plus the latest order and payment ids, which the client compares against its
 * own baseline to detect a brand-new order/payment and play the alert sound.
 */
class NotificationController extends AdminController
{
    public function poll(): JsonResponse
    {
        return response()->json([
            'pendingPayments' => Payment::whereIn('status', ['pending', 'review'])->count(),
            'lastPaymentId' => (int) Payment::max('id'),
            'lastOrderId' => (int) Order::max('id'),
        ]);
    }
}
