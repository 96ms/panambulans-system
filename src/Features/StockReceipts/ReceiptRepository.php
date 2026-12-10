<?php

declare(strict_types=1);

namespace App\Features\StockReceipts;

use PDO;

final readonly class ReceiptRepository {
    public function __construct(private PDO $pdo) {
        
    }

    public function listRecent(int $page, int $perPage): array {
        $countStmt = $this->pdo->query('SELECT COUNT(*) FROM stock_receipts');
        $total = $countStmt !== false ? (int) $countStmt->fetchColumn() : 0;

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->pdo->prepare(
            'SELECT r.id, r.quantity, r.is_correction, r.note, r.received_at,
                    p.name AS product_name, u.symbol AS unit_symbol, usr.full_name AS user_name
             FROM stock_receipts r
             INNER JOIN products p ON p.id = r.product_id
             INNER JOIN measurement_units u ON u.id = p.unit_id
             INNER JOIN users usr ON usr.id = r.user_id
             ORDER BY r.received_at DESC, r.id DESC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
        ];
    }
}