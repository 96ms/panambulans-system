<?php

declare(strict_types=1);

namespace App\Features\StockReceipts;

final readonly class ReceiptInput {
    public function __construct(
        public int $productId,
        public string $quantityRaw,
        public string $receivedAtRaw,
        public bool $isCorrection,
        public string $note,
    ) {
        
    }
}