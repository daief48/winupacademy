<?php

namespace App\Services\Payments;

/** What a gateway's server-side verification said. Built only from gateway API responses. */
final class VerificationResult
{
    public const PAID = 'paid';

    public const FAILED = 'failed';

    public const CANCELLED = 'cancelled';

    public const PENDING = 'pending';

    /** Verified paid, but the gateway flags it (e.g. SSLCommerz risk): hold for admin review. */
    public const REVIEW = 'review';

    /** The response does not belong to this payment (reference mismatch): change nothing. */
    public const INVALID = 'invalid';

    /** @param array<string,mixed> $payload raw gateway response (redacted before storing) */
    public function __construct(
        public readonly string $state,
        public readonly ?string $amount = null,
        public readonly ?string $currency = null,
        public readonly ?string $gatewayPaymentId = null,
        public readonly ?string $transactionId = null,
        public readonly array $payload = [],
        public readonly ?string $reason = null,
    ) {}
}
