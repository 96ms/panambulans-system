<?php

declare(strict_types=1);

namespace App\Features\Reports;

final readonly class SqlFilter
{
    public function __construct(
        public string $where,
        public array $params,
    ) {}
}
