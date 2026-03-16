<?php

namespace App\Models\Concerns;

trait HasBinaryUuidV7PrimaryKey
{
    protected $primaryKey = 'uuid_v7';

    public $incrementing = false;

    protected $keyType = 'string';
}
