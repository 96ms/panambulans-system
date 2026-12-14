<?php

declare(strict_types=1);

namespace App\Features\AdminAmbulances;

final readonly class AmbulanceInput
{
    public function __construct(
        public string $code,
        public string $registrationNumber,
        public bool $isActive = true,
    ) {}
}
