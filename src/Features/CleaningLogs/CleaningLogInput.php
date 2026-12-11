<?php

declare(strict_types=1);

namespace App\Features\CleaningLogs;

final readonly class CleaningLogInput {
    public function __construct(
        public int $ambulanceId,
        public string $workDate,
        public string $startedAt,
        public string $endedAt,
        public bool $endsNextDay,
        public array $selectedTaskIds,
        public string $notes,
    ) {
        
    }
}