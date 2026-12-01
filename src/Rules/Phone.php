<?php

namespace InternetGuru\LaravelCommon\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InternetGuru\LaravelCommon\Support\PhoneNumber;

class Phone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! PhoneNumber::isValid($value)) {
            $fail(__('ig-common::messages.validation.phone', ['example' => PhoneNumber::example()]));
        }
    }
}
