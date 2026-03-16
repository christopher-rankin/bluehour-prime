<?php

namespace App\Models\Concerns;

trait HasBinaryUuidV7PrimaryKey
{
    public function initializeHasBinaryUuidV7PrimaryKey(): void
    {
        $this->setKeyName('uuid_v7');
        $this->setIncrementing(false);
        $this->setKeyType('string');
    }

    public function getKeyName(): string
    {
        return 'uuid_v7';
    }

    public function getIncrementing(): bool
    {
        return false;
    }

    public function getKeyType(): string
    {
        return 'string';
    }
}
