<?php

declare(strict_types=1);

namespace App\Features\AdminDictionaries;

final readonly class SectionInput
{
    public function __construct(
        public string $name,
        public string $description,
        public bool $isRequired,
        public int $sortOrder,
        public bool $isActive = true,
    ) {}
}
