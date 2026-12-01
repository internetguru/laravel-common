<?php

namespace InternetGuru\LaravelCommon\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InternetGuru\LaravelCommon\Support\PhoneNumber;
use InvalidArgumentException;

/**
 * @implements CastsAttributes<string|null, string|null>
 */
class E164PhoneCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : (string) $value;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        return PhoneNumber::toE164((string) $value)
            ?? throw new InvalidArgumentException("The {$key} attribute is not a valid phone number.");
    }
}
