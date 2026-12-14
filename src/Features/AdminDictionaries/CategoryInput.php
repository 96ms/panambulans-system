<?php

declare(strict_types=1);

namespace App\Features\AdminDictionaries;

final readonly class CategoryInput
{
    public function __construct(public string $name, public bool $isActive = true) {}
}
