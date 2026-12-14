<?php

declare(strict_types=1);

namespace App\Features\AdminDictionaries;

final readonly class UnitInput
{
    public function __construct(public string $name, public string $symbol, public bool $isActive = true) {}
}
