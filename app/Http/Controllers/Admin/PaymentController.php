<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Exceptions\FulfilmentException;
use App\Models\Payment;
use App\Services\Admin\PayloadRedactor;
use App\Services\EnrollmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentController extends AdminController
{
    private const MANUAL = ['manual_bkash', 'manual_nagad'];

    public function index(Request $request)
    {
        $queue = $request->query('view') === 'queue';

        $payments = Payment::query()->with(['order.user:id,name,email', 'order.course:id,title', 'order.quiz:id,title', 'order.bundle:id,title'])
            ->when($queue, fn ($q) => $q->where(fn ($w) => $w->where(fn ($m) => $m->whereIn('status', ['review', 'pending'])->whereIn('gateway', self::MANUAL))
                ->orWhere('status', 'review')))
            ->when($request->string('q')->trim()->value(), function ($q, $term) {
                $like = $this->like($term);
                $q->where(fn ($w) => $w->where('transaction_id', 'like', $like)->orWhere('sender_number', 'like', $like)
                    ->orWhereHas('order', fn ($o) => $o->where('order_number', 'like', $like)
                        ->orWhereHas('user', fn ($u) => $u->where('email', 'like', $like)->orWhere('name', 'like', $like))));
            })
            ->when(PaymentStatus::tryFrom((string) $request->query('status')), fn ($q, $s) => $q->where('status', $s->value))
            ->when(PaymentGateway::tryFrom((string) $request->query('gateway')), fn ($q, $g) => $q->where('gateway', $g->value))
            ->orderBy('id', $queue ? 'asc' : 'desc')
            ->paginate(self::PER_PAGE)->withQueryString();

        $pending = Payment::where(fn ($w) => $w->where(fn ($m) => $m->whereIn('status', ['review', 'pending'])->whereIn('gateway', self::MANUAL))
            ->orWhere('status', 'review'))->count();

        return view('admin.payments.index', compact('payments', 'queue', 'pending'));
    }

    public function show(Payment $payment)
    {
        $payment->load(['order.user', 'order.course', 'order.quiz', 'order.bundle', 'order.payments', 'verifier:id,name']);

        return view('admin.payments.show', [
            'payment' => $payment,
            'payload' => $payment->payload ? json_encode(PayloadRedactor::redact($payment->payload), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'canApprove' => $this->approvable($payment) && $payment->order->status !== OrderStatus::Refunded,
            'canReject' => in_array($payment->status, [PaymentStatus::Review, PaymentStatus::Pending, PaymentStatus::Initiated], true),
        ]);
    }

    public function approve(Request $request, Payment $payment, EnrollmentService $enrollments): RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:500']]);

        if ($payment->status === PaymentStatus::Success) {
            return back()->with('info', 'This payment is already approved.');
        }
        if (! $this->approvable($payment)) {
            return back()->with('error', in_array($payment->gateway->value, self::MANUAL, true)
                ? 'Only payments awaiting review (or earlier rejected ones) can be approved.'
                : 'Online payments are settled only by gateway verification; an admin can approve one only while it is flagged for review.');
        }

        $order = $payment->order;
        try {
            $enrollments->fulfilOrder($order, $payment, $request->user());
        } catch (FulfilmentException $e) {
            $this->log('payment.approve_failed', $payment, "Approval of payment #{$payment->id} failed: ".$e->getMessage());

            return back()->with('error', 'Could not approve: '.$e->getMessage());
        }

        $this->appendNote($payment, 'Approved', $data['note'] ?? null, $request);
        $this->log('payment.approved', $payment, "Approved payment #{$payment->id} for order {$order->order_number}", ['note' => $data['note'] ?? null]);

        return redirect()->route('admin.payments.show', $payment)->with('success', 'Payment approved and the student now has access.');
    }

    public function reject(Request $request, Payment $payment, EnrollmentService $enrollments): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'min:3', 'max:500']]);

        if (! in_array($payment->status, [PaymentStatus::Review, PaymentStatus::Pending, PaymentStatus::Initiated], true)) {
            return back()->with('error', 'This payment can no longer be rejected.');
        }

        $enrollments->rejectPayment($payment, $request->user(), $data['note']);
        $this->appendNote($payment, 'Rejected', $data['note'], $request);
        $this->log('payment.rejected', $payment, "Rejected payment #{$payment->id}", ['note' => $data['note']]);

        return redirect()->route('admin.payments.show', $payment)->with('success', 'Payment rejected. Nothing was granted.');
    }

    /**
     * Manual (TrxID) payments: review / pending / earlier-rejected. Online gateway payments are settled by server-side
     * verification only; the single exception is the 'review' state those flows raise (amount mismatch, duplicate,
     * coupon limit, incomplete gateway response), which an admin must be able to resolve.
     */
    private function approvable(Payment $payment): bool
    {
        if (in_array($payment->gateway->value, self::MANUAL, true)) {
            return in_array($payment->status, [PaymentStatus::Review, PaymentStatus::Pending, PaymentStatus::Failed], true);
        }

        return $payment->status === PaymentStatus::Review;
    }

    private function appendNote(Payment $payment, string $verb, ?string $note, Request $request): void
    {
        $order = $payment->order()->first();
        $line = now()->format('Y-m-d H:i').' '.$verb.' payment #'.$payment->id.' by '.$request->user()->name.($note ? ': '.$note : '');
        $order->forceFill(['admin_note' => trim(($order->admin_note ? $order->admin_note."\n" : '').$line)])->save();
    }
}
