<?php

declare(strict_types=1);

namespace App\Shared\Config;

enum UserRole: string
{
    // case Root = 'root';
    case Admin = 'admin';
    case Storekeeper = 'storekeeper';
    case Cleaner = 'cleaner';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Storekeeper => 'Magazynier',
            self::Cleaner => 'Pracownik sprzatajcay',
        };
    }
}
