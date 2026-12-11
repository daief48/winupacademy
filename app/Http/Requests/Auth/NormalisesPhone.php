<?php

namespace App\Http\Requests\Auth;

/** Normalises Bangladesh mobile numbers ("+880 1712-345678" -> "01712345678") before validation. */
trait NormalisesPhone
{
    public const PHONE_REGEX = '/^01[3-9]\d{8}$/';

    protected function normalisePhone(): void
    {
        $phone = $this->input('phone');

        if (! is_string($phone) || trim($phone) === '') {
            $this->merge(['phone' => null]);

            return;
        }

        $digits = preg_replace('/[\s\-().]/', '', $phone);
        $digits = preg_replace('/^(?:\+?880|\+?88)(?=01)/', '', $digits);
        $this->merge(['phone' => $digits]);
    }

    protected function phoneRules(): array
    {
        return ['nullable', 'string', 'regex:'.self::PHONE_REGEX];
    }

    protected function phoneMessages(): array
    {
        return ['phone.regex' => 'Enter a valid Bangladesh mobile number, for example 01712345678.'];
    }
}
