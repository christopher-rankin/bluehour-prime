<?php

namespace App\Support;

use Illuminate\Support\Str;

class UuidV7
{
    public static function generateBinary(): string
    {
        return self::stringToBinary((string) Str::uuid7());
    }

    public static function stringToBinary(string $uuid): string
    {
        return hex2bin(str_replace('-', '', trim($uuid))) ?: '';
    }

    public static function binaryToString(?string $binary): ?string
    {
        if (! is_string($binary) || strlen($binary) !== 16) {
            return null;
        }

        $hex = bin2hex($binary);

        return implode('-', [
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12),
        ]);
    }
}
