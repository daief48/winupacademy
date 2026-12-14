<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentGateway;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Order;
use App\Services\Admin\CsvExport;
use App\Services\EnrollmentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class OrderController extends AdminController
{
    public function index(Request $request)
    {
        // Separate sidebar entries, one controller: course vs quiz/package vs PDF orders.
        $kind = match (true) {
            $request->routeIs('admin.orders.quizzes') => 'quiz',
            $request->routeIs('admin.orders.pdfs') => 'pdf',
            default => 'course',
        };

        $orders = $this->filtered($request, $kind)->with(['user:id,name,email,phone', 'course:id,title', 'quiz:id,title', 'bundle:id,title', 'pdf:id,title', 'payments'])
            ->latest('id')->paginate(self::PER_PAGE)->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'kind' => $kind,
            'courses' => Course::orderBy('title')->pluck('title', 'id'),
        ]);
    }

    public function export(Request $request)
    {
        $query = $this->filtered($request)->with(['user:id,name,email', 'course:id,title', 'quiz:id,title', 'bundle:id,title', 'payments'])->latest('id');

        $rows = (function () use ($query) {
            foreach ($query->lazyById(500) as $o) {
                $payment = $o->payments->first();
                yield [
                    $o->order_number, $o->created_at?->toDateTimeString(), $o->user?->name, $o->user?->email, $o->course?->title,
                    $o->subtotal, $o->discount, $o->total, $o->currency, $o->coupon_code, $o->status->value,
                    $payment?->gateway->value, $payment?->transaction_id, $o->paid_at?->toDateTimeString(),
                ];
            }
        })();

        $this->log('orders.exported', null, 'Exported orders to CSV');

        return CsvExport::download('orders-'.now()->format('Ymd-His').'.csv', [
            'order_number', 'created_at', 'student', 'email', 'course', 'subtotal', 'discount', 'total', 'currency', 'coupon', 'status', 'gateway', 'transaction_id', 'paid_at',
        ], $rows);
    }

    public function show(Order $order)
    {
        $order->load(['user', 'course', 'quiz', 'bundle', 'pdf', 'coupon', 'payments.verifier:id,name']);
        $enrollment = Enrollment::where('user_id', $order->user_id)->where('course_id', $order->course_id)->first();

        return view('admin.orders.show', compact('order', 'enrollment'));
    }

    public function refund(Request $request, Order $order, EnrollmentService $enrollments): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'min:3', 'max:500']]);

        if ($order->status !== OrderStatus::Paid) {
            return back()->with('error', 'Only paid orders can be refunded.');
        }

        $enrollments->refundOrder($order, $data['note']);
        $this->log('order.refunded', $order, "Refunded order {$order->order_number}", ['note' => $data['note']]);

        return back()->with('success', 'Order marked refunded and access removed (unless another paid order covers the course). Return the money through the gateway or bKash/Nagad yourself.');
    }

    private function filtered(Request $request, ?string $kind = null): Builder
    {
        return Order::query()
            ->when($kind === 'course', fn ($q) => $q->whereNotNull('course_id'))
            ->when($kind === 'quiz', fn ($q) => $q->where(fn ($w) => $w->whereNotNull('quiz_id')->orWhereNotNull('quiz_bundle_id')))
            ->when($kind === 'pdf', fn ($q) => $q->whereNotNull('pdf_id'))
            ->when($request->string('q')->trim()->value(), function ($q, $term) {
                $like = $this->like($term);
                $q->where(fn ($w) => $w->where('order_number', 'like', $like)->orWhere('coupon_code', 'like', $like)
                    ->orWhereHas('user', fn ($u) => $u->where('email', 'like', $like)->orWhere('name', 'like', $like))
                    ->orWhereHas('payments', fn ($p) => $p->where('transaction_id', 'like', $like)));
            })
            ->when(OrderStatus::tryFrom((string) $request->query('status')), fn ($q, $s) => $q->where('status', $s->value))
            ->when(PaymentGateway::tryFrom((string) $request->query('gateway')), fn ($q, $g) => $q->whereHas('payments', fn ($p) => $p->where('gateway', $g->value)))
            ->when($request->integer('course'), fn ($q, $id) => $q->where('course_id', $id))
            ->when($this->date($request->query('from')), fn ($q, $d) => $q->where('created_at', '>=', $d->startOfDay()))
            ->when($this->date($request->query('to')), fn ($q, $d) => $q->where('created_at', '<=', $d->endOfDay()));
    }

    private function date(mixed $value): ?Carbon
    {
        try {
            return is_string($value) && $value !== '' ? Carbon::createFromFormat('Y-m-d', $value) : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
