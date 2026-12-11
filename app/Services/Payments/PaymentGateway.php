<?php

namespace App\Services\Payments;

use App\Enums\PaymentGateway as Gateway;
use App\Models\Order;
use App\Models\Payment;

/** Common contract for the API gateways (bKash, Nagad, SSLCommerz) and the local sandbox. */
interface PaymentGateway
{
    public function key(): Gateway;

    /** True only when credentials are configured (sandbox: only in local/testing). */
    public function isAvailable(): bool;

    /**
     * Start a payment session at the gateway and return the URL to send the buyer to.
     * May store gateway ids / our reference on $payment. Must never trust or expose secrets.
     *
     * @throws GatewayException
     */
    public function initiate(Order $order, Payment $payment): string;

    /**
     * Server-to-server confirmation. $input is whatever the browser/IPN delivered and is NEVER trusted:
     * it is only used to know which remote transaction to ask the gateway about.
     *
     * @param  array<string,mixed>  $input
     *
     * @throws GatewayException when the gateway cannot be reached or answers nonsense (payment stays open)
     */
    public function verify(Payment $payment, array $input): VerificationResult;
}
