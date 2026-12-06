<?php

namespace InternetGuru\LaravelCommon\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InternetGuru\LaravelCommon\Support\Uuid32 as Uuid32Format;

class Uuid32 implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! Uuid32Format::isValid($value)) {
            $fail(__('ig-common::messages.validation.uuid32'));
        }
    }
}
