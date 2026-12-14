<?php

declare(strict_types=1);

namespace App\Features\Reports;

final readonly class DateRange
{
    public function __construct(
        public string $from,
        public string $to,
    ) {}
}
