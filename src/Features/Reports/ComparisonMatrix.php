<?php

declare(strict_types=1);

namespace App\Features\Reports;

final readonly class ComparisonMatrix
{
    public function __construct(
        public array $ambulances,
        public array $rows,
    ) {}
}
