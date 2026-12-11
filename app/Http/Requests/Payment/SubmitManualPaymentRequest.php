<?php

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

class SubmitManualPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ownership is enforced in the controller
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'sender_number' => ['required', 'string', 'max:20'],
            'trx_id' => ['required', 'string', 'max:30'],
        ];
    }

    public function attributes(): array
    {
        return ['sender_number' => 'sender number', 'trx_id' => 'TrxID'];
    }
}
