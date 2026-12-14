<?php

declare(strict_types=1);

namespace App\Features\Products;

final readonly class ProductInput
{
    public function __construct(
        public string $name,
        public int $categoryId,
        public int $unitId,
        public string $description,
        public bool $isActive,
    ) {}
}
