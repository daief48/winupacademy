<?php

namespace App\Http\Requests\Payment;

use App\Enums\PaymentGateway;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChooseGatewayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Free (100% coupon) orders do not need a method; availability is re-checked server-side.
            'gateway' => ['nullable', Rule::in(array_map(fn (PaymentGateway $g) => $g->value, array_filter(
                PaymentGateway::cases(), fn (PaymentGateway $g) => $g !== PaymentGateway::Free,
            )))],
        ];
    }

    public function gateway(): ?PaymentGateway
    {
        return $this->validated('gateway') ? PaymentGateway::from($this->validated('gateway')) : null;
    }
}
