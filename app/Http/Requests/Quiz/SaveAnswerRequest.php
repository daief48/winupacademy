<?php

namespace App\Http\Requests\Quiz;

use Illuminate\Foundation\Http\FormRequest;

class SaveAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ownership is enforced in the controller via AccessService::canAccessAttempt()
    }

    public function rules(): array
    {
        return [
            'question_id' => ['required', 'integer', 'min:1'],
            'option_ids' => ['present', 'array', 'max:12'],
            'option_ids.*' => ['integer', 'min:1', 'distinct'],
        ];
    }
}
