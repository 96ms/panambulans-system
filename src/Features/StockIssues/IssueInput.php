<?php 

declare(strict_types=1);

namespace App\Features\StockIssues;

final readonly class IssueInput {
        public function __construct(
        public int $ambulanceId,
        public int $productId,
        public string $quantityRaw,
        public string $issuedAtRaw,
        public string $reason = '',
    ) {
        
    }
}