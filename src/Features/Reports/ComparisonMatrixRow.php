<?php

declare(strict_types=1);

namespace App\Features\Reports;

final readonly class ComparisonMatrixRow
{
    public function __construct(
        public string $productName,
        public string $unitSymbol,
        public array $byAmbulance,
        public int $totalMilli,
    ) {}
}
