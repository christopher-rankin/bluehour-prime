<?php

namespace App\Models\Concerns;

use App\Support\UuidV7;
use Illuminate\Support\Str;

trait ResolvesRouteBindingByUuidV7
{
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        if ($field !== null) {
            return parent::resolveRouteBindingQuery($query, $value, $field);
        }

        $normalizedValue = trim((string) $value);

        if ($normalizedValue !== '' && Str::isUuid($normalizedValue)) {
            return $query->where($this->qualifyColumn('uuid_v7'), UuidV7::stringToBinary($normalizedValue));
        }

        if ($normalizedValue !== '' && ctype_digit($normalizedValue)) {
            return $query->where($this->qualifyColumn($this->getKeyName()), (int) $normalizedValue);
        }

        return parent::resolveRouteBindingQuery($query, $value, $field);
    }
}
