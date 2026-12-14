<?php

declare(strict_types=1);

namespace App\Features\AdminDictionaries;

final readonly class TaskInput
{
    public function __construct(
        public int $sectionId,
        public string $name,
        public bool $isPeriodic,
        public int $sortOrder,
        public bool $isActive = true,
    ) {}
}
