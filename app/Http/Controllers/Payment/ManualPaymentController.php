<?php

namespace App\Http\Controllers\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentGateway;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\SubmitManualPaymentRequest;
use App\Models\Order;
use App\Models\Setting;
use App\Services\Payments\GatewayManager;
use App\Services\Payments\ManualPaymentService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ManualPaymentController extends Controller
{
    public function __construct(
        private readonly GatewayManager $gateways,
        private readonly ManualPaymentService $manual,
    ) {}

    public function show(Request $request, Order $order, string $method)
    {
        $gateway = $this->resolve($request, $order, $method);

        if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::Failed], true)) {
            return redirect()->route('orders.show', $order);
        }

        return view('orders.manual', [
            'order' => $order->load('course'),
            'gateway' => $gateway,
            'method' => $method,
            'number' => $this->gateways->manualNumber($gateway),
            'instructions' => Setting::get('payment.manual.instructions'),
        ]);
    }

    public function store(SubmitManualPaymentRequest $request, Order $order, string $method)
    {
        $gateway = $this->resolve($request, $order, $method);
        $data = $request->validated();

        try {
            $this->manual->submit($order, $gateway, $data['sender_number'], $data['trx_id']);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['trx_id' => $e->getMessage()]);
        }

        return redirect()->route('orders.show', $order)
            ->with('success', 'Thank you. We received your TrxID and will verify it shortly. Premium access starts once it is approved.');
    }

    private function resolve(Request $request, Order $order, string $method): PaymentGateway
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $gateway = $this->gateways->manualFromMethod($method);
        abort_unless($gateway && $this->gateways->isAvailable($gateway), 404);

        return $gateway;
    }
}
