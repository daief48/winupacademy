<?php

namespace App\Services\Payments;

use App\Enums\PaymentGateway as Gateway;
use App\Models\Setting;
use App\Services\Payments\Gateways\BkashGateway;
use App\Services\Payments\Gateways\NagadGateway;
use App\Services\Payments\Gateways\SandboxGateway;
use App\Services\Payments\Gateways\SslcommerzGateway;

class GatewayManager
{
    /** Gateways handled by a driver (everything except manual and free). */
    public function driver(Gateway $gateway): PaymentGateway
    {
        return match ($gateway) {
            Gateway::Bkash => app(BkashGateway::class),
            Gateway::Nagad => app(NagadGateway::class),
            Gateway::Sslcommerz => app(SslcommerzGateway::class),
            Gateway::Sandbox => app(SandboxGateway::class),
            default => throw new GatewayException('This payment method has no online gateway.'),
        };
    }

    public function isManual(Gateway $gateway): bool
    {
        return in_array($gateway, [Gateway::ManualBkash, Gateway::ManualNagad], true);
    }

    /** Receiving number for a manual method, or null when the owner has not set one. */
    public function manualNumber(Gateway $gateway): ?string
    {
        $key = match ($gateway) {
            Gateway::ManualBkash => 'payment.manual.bkash_number',
            Gateway::ManualNagad => 'payment.manual.nagad_number',
            default => null,
        };
        $value = $key ? trim((string) Setting::get($key, '')) : '';

        return $value !== '' ? $value : null;
    }

    public function isAvailable(Gateway $gateway): bool
    {
        return match ($gateway) {
            Gateway::ManualBkash, Gateway::ManualNagad => config('payment.manual.enabled') && $this->manualNumber($gateway) !== null,
            Gateway::Free => false,
            default => $this->driver($gateway)->isAvailable(),
        };
    }

    /**
     * Methods offered at checkout, in display order.
     *
     * @return list<Gateway>
     */
    public function available(): array
    {
        return array_values(array_filter(
            [Gateway::Bkash, Gateway::Nagad, Gateway::Sslcommerz, Gateway::ManualBkash, Gateway::ManualNagad, Gateway::Sandbox],
            fn (Gateway $g) => $this->isAvailable($g),
        ));
    }

    /** Map the {method} URL segment (bkash|nagad) to the manual gateway. */
    public function manualFromMethod(string $method): ?Gateway
    {
        return match ($method) {
            'bkash' => Gateway::ManualBkash,
            'nagad' => Gateway::ManualNagad,
            default => null,
        };
    }
}
