<?php

declare(strict_types=1);

namespace App\Shared\Config;

enum ProductStatusFilter: string
{
    case All = 'all';
    case Active = 'active';
    case Inactive = 'inactive';

    public static function fromInput(string $value): self
    {
        return self::tryFrom($value) ?? self::Active;
    }
}
