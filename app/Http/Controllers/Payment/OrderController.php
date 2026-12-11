<?php

namespace App\Http\Controllers\Payment;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\ChooseGatewayRequest;
use App\Models\Order;
use App\Services\Payments\CheckoutService;
use App\Services\Payments\GatewayException;
use App\Services\Payments\GatewayManager;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkout,
        private readonly GatewayManager $gateways,
    ) {}

    public function show(Request $request, Order $order)
    {
        $this->own($request, $order);
        $order->load(['course', 'payments']);

        $payable = in_array($order->status, [OrderStatus::Pending, OrderStatus::Failed], true)
            && ! $order->payments->contains(fn ($p) => $p->status->value === 'review')
            && ! $this->checkout->isExpired($order);

        return view('orders.show', [
            'order' => $order,
            'payments' => $order->payments,
            'gateways' => $payable ? $this->gateways->available() : [],
            'manager' => $this->gateways,
            'expired' => $this->checkout->isExpired($order),
        ]);
    }

    public function pay(ChooseGatewayRequest $request, Order $order)
    {
        $this->own($request, $order);
        $gateway = $request->gateway();

        if (! $gateway) {
            return redirect()->route('orders.show', $order)->withErrors(['gateway' => 'Choose a payment method.']);
        }

        if ($this->checkout->isExpired($order)) {
            return redirect()->route('orders.show', $order)->with('error', CheckoutService::EXPIRED_MESSAGE);
        }

        try {
            $url = $this->checkout->beginPayment($order, $gateway);
        } catch (GatewayException) {
            return redirect()->route('orders.show', $order)->with('error', 'We could not start that payment. Please try again or choose another method.');
        }

        return redirect()->away($url);
    }

    public function cancel(Request $request, Order $order)
    {
        $this->own($request, $order);

        return redirect()->route('orders.show', $order)->with(
            $this->checkout->cancelOrder($order) ? 'info' : 'error',
            $order->refresh()->status === OrderStatus::Cancelled ? 'Order cancelled.' : 'This order can no longer be cancelled.',
        );
    }

    public function receipt(Request $request, Order $order)
    {
        $this->own($request, $order);

        if (! $order->isPaid()) {
            return redirect()->route('orders.show', $order)->with('warning', 'A receipt is available once the payment is confirmed.');
        }

        $order->load(['course', 'user', 'payments']);
        $payment = $order->payments->firstWhere('status.value', 'success');

        return view('orders.receipt', ['order' => $order, 'payment' => $payment]);
    }

    private function own(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }
}
