<?php

namespace App\Models\Concerns;

trait UsesUuidV7AsRouteKey
{
    public function getRouteKey(): mixed
    {
        return $this->uuid_v7_text ?: parent::getRouteKey();
    }
}
