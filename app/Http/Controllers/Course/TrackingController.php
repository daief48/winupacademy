<?php

namespace App\Http\Controllers\Course;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

/**
 * No-login order tracking for course buyers: enter the tracking (order) number + the phone used at
 * purchase to see the course, amount, verification status and a receipt PDF. Matching on both fields
 * keeps one buyer from reading another's order by guessing a number.
 */
class TrackingController extends Controller
{
    public function __construct(private readonly CoursePurchaseController $purchases) {}

    public function show()
    {
        return view('courses.tracking', ['order' => null, 'receiptUrl' => null]);
    }

    public function lookup(Request $request)
    {
        $data = $request->validate([
            'order_number' => ['required', 'string', 'max:40'],
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $order = Order::query()
            ->whereNotNull('course_id')
            ->where('order_number', trim($data['order_number']))
            ->where('buyer_phone', $this->normalisePhone($data['phone']))
            ->with('course')
            ->first();

        if (! $order) {
            return back()->withInput()->withErrors([
                'order_number' => 'We could not find an order with that tracking number and phone. Please check both and try again.',
            ]);
        }

        return view('courses.tracking', [
            'order' => $order,
            'receiptUrl' => $this->purchases->signedReceiptUrl($order),
        ]);
    }

    private function normalisePhone(string $phone): string
    {
        $digits = preg_replace('/[\s\-().]/', '', $phone);

        return (string) preg_replace('/^(?:\+?880|\+?88)(?=01)/', '', $digits);
    }
}
