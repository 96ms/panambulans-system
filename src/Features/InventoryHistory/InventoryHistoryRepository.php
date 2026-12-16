<?php

declare(strict_types=1);

namespace App\Features\InventoryHistory;

use App\Shared\Config\InventoryOperationType;
use PDO;

final readonly class InventoryHistoryRepository
{
    public function __construct(private PDO $pdo) {}

    public function search(int $productId, ?InventoryOperationType $operationType, string $dateFrom, string $dateTo, int $page, int $perPage): array
    {
        $conditions = [];
        $params = [];

        if ($productId > 0) {
            $conditions[] = 'l.product_id = :product_id';
            $params['product_id'] = $productId;
        }

        if ($operationType instanceof InventoryOperationType) {
            $conditions[] = 'l.operation_type = :op_type';
            $params['op_type'] = $operationType->value;
        }

        if ($dateFrom !== '') {
            $conditions[] = 'l.occurred_at >= :date_from';
            $params['date_from'] = $dateFrom . ' 00:00:00';
        }

        if ($dateTo !== '') {
            $conditions[] = 'l.occurred_at <= :date_to';
            $params['date_to'] = $dateTo . ' 23:59:59';
        }

        $where = $conditions !== [] ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM inventory_ledger l {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $perPageSafe = max(1, $perPage);
        $totalPages = max(1, (int) ceil($total / $perPageSafe));
        $effectivePage = min(max(1, $page), $totalPages);

        if ($total === 0) {
            return [
                'items' => [],
                'total' => 0,
                'page' => 1,
                'totalPages' => 1,
            ];
        }

        $offset = ($effectivePage - 1) * $perPageSafe;
        $stmt = $this->pdo->prepare(
            "SELECT l.id, l.operation_type, l.reference_id, l.quantity_delta, l.stock_after, l.description, l.occurred_at,
                    p.name AS product_name, u.symbol AS unit_symbol, usr.full_name AS user_name
             FROM inventory_ledger l
             INNER JOIN products p ON p.id = l.product_id
             INNER JOIN measurement_units u ON u.id = p.unit_id
             INNER JOIN users usr ON usr.id = l.user_id
             {$where}
             ORDER BY l.occurred_at DESC, l.id DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val);
        }
        $stmt->bindValue(':limit', $perPageSafe, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $effectivePage,
            'totalPages' => $totalPages,
        ];
    }
}
