<?php

namespace InternetGuru\LaravelCommon\Traits;

use Illuminate\Database\Eloquent\Concerns\HasUniqueStringIds;
use InternetGuru\LaravelCommon\Support\Uuid32;

trait HasUuid32Key // @phpstan-ignore trait.unused (used by the applications)
{
    use HasUniqueStringIds;

    public function newUniqueId(): string
    {
        return Uuid32::generate();
    }

    // Also accepts the older time-ordered keys of the same format, so their records still resolve
    protected function isValidUniqueId(mixed $value): bool
    {
        return Uuid32::isValid($value);
    }
}
