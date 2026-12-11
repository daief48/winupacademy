<?php

namespace App\Http\Controllers\Payment;

use App\Enums\PaymentGateway;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Payments\PaymentProcessor;
use Illuminate\Http\Request;

/**
 * Browser returns and IPNs. Nothing in the request is trusted: it only identifies which payment to
 * verify, and PaymentProcessor asks the gateway server-to-server before anything is granted.
 */
class CallbackController extends Controller
{
    public function __construct(private readonly PaymentProcessor $processor) {}

    public function bkash(Request $request)
    {
        $payment = $this->find(PaymentGateway::Bkash, 'gateway_payment_id', $request->query('paymentID'));

        $this->processor->process($payment, ['status' => $request->query('status')]);

        return $this->back($payment);
    }

    public function nagad(Request $request)
    {
        $payment = $this->find(PaymentGateway::Nagad, 'gateway_payment_id', $request->query('payment_ref_id'));

        $this->processor->process($payment, []);

        return $this->back($payment);
    }

    public function sslcommerzSuccess(Request $request)
    {
        return $this->ssl($request, 'success');
    }

    public function sslcommerzFail(Request $request)
    {
        return $this->ssl($request, 'fail');
    }

    public function sslcommerzCancel(Request $request)
    {
        return $this->ssl($request, 'cancel');
    }

    public function sslcommerzIpn(Request $request)
    {
        $payment = $this->find(PaymentGateway::Sslcommerz, 'transaction_id', $request->input('tran_id'));
        $this->processor->process($payment, ['val_id' => $request->input('val_id'), 'callback' => 'ipn']);

        return response('OK', 200);
    }

    private function ssl(Request $request, string $callback)
    {
        $payment = $this->find(PaymentGateway::Sslcommerz, 'transaction_id', $request->input('tran_id'));
        $this->processor->process($payment, ['val_id' => $request->input('val_id'), 'callback' => $callback]);

        return $this->back($payment);
    }

    private function find(PaymentGateway $gateway, string $column, mixed $value): Payment
    {
        abort_unless(is_string($value) && $value !== '' && strlen($value) <= 100, 404);

        return Payment::query()->where('gateway', $gateway->value)->where($column, $value)->firstOrFail();
    }

    /** 303 so the follow-up request is a GET (top-level, carries the session cookie). */
    private function back(Payment $payment)
    {
        return redirect()->route('orders.show', $payment->order()->firstOrFail(), 303);
    }
}
