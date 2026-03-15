<?php

namespace App\Models\Concerns;

use App\Support\UuidV7;

trait HasUuidV7Text
{
    public function getUuidV7TextAttribute(mixed $value): ?string
    {
        if (is_string($value) && $value !== '') {
            return strtolower($value);
        }

        return UuidV7::binaryToString($this->attributes['uuid_v7'] ?? null);
    }
}
