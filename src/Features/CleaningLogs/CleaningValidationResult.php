<?php

declare(strict_types=1);

namespace App\Features\CleaningLogs;

final readonly class CleaningValidationResult
{
    public function __construct(
        public array $errors,
        public int $durationMinutes,
        public string $startedTime,
        public string $endedTime,
        public array $resolvedTasks,
        public string $ambulanceCode = '',
    ) {}
}
