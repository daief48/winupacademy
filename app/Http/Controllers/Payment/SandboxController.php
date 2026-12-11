<?php

namespace App\Http\Controllers\Payment;

use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Payments\Gateways\SandboxGateway;
use App\Services\Payments\PaymentProcessor;
use Illuminate\Http\Request;

/** Local/testing-only simulated pay page. Every action 404s elsewhere. */
class SandboxController extends Controller
{
    public function show(Request $request, Payment $payment)
    {
        $this->guard($request, $payment);

        return view('payment.sandbox', ['payment' => $payment, 'order' => $payment->order()->with('course')->first()]);
    }

    public function complete(Request $request, Payment $payment, PaymentProcessor $processor)
    {
        $this->guard($request, $payment);
        $data = $request->validate(['outcome' => ['required', 'in:success,fail,cancel']]);

        if (in_array($payment->status, [PaymentStatus::Initiated, PaymentStatus::Pending], true)) {
            // Record what the "gateway" says; the processor then verifies and settles it like any other gateway.
            $payload = $payment->payload ?? [];
            $payload['sandbox'] = ['outcome' => $data['outcome'], 'at' => now()->toIso8601String()];
            $payment->forceFill(['payload' => $payload])->save();

            $processor->process($payment);
        }

        return redirect()->route('orders.show', $payment->order()->firstOrFail());
    }

    private function guard(Request $request, Payment $payment): void
    {
        abort_unless(SandboxGateway::permitted(), 404);
        abort_unless($payment->gateway === PaymentGateway::Sandbox, 404);
        abort_unless($payment->order()->where('user_id', $request->user()->id)->exists(), 404);
    }
}
