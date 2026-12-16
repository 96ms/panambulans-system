<?php

declare(strict_types=1);

namespace App\Features\StockIssues;

use PDO;

final readonly class IssueRepository
{
    public function __construct(private PDO $pdo) {}

    public function listIssues(?int $onlyUserId, int $page, int $perPage): array
    {
        $where = $onlyUserId !== null ? 'WHERE i.user_id = :user_id' : '';
        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM stock_issues i {$where}");
        if ($onlyUserId !== null) {
            $countStmt->bindValue(':user_id', $onlyUserId, PDO::PARAM_INT);
        }
        $countStmt->execute();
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
            "SELECT i.id, i.user_id, i.quantity, i.issued_at, i.is_cancelled,
                    a.code AS ambulance_code, p.name AS product_name,
                    u.symbol AS unit_symbol, usr.full_name AS user_name
             FROM stock_issues i
             INNER JOIN ambulances a ON a.id = i.ambulance_id
             INNER JOIN products p ON p.id = i.product_id
             INNER JOIN measurement_units u ON u.id = p.unit_id
             INNER JOIN users usr ON usr.id = i.user_id
             {$where}
             ORDER BY i.issued_at DESC, i.id DESC
             LIMIT :limit OFFSET :offset"
        );
        if ($onlyUserId !== null) {
            $stmt->bindValue(':user_id', $onlyUserId, PDO::PARAM_INT);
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

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT i.id, i.ambulance_id, i.product_id, i.user_id, i.quantity, i.issued_at, i.is_cancelled,
                    a.code AS ambulance_code, p.name AS product_name, u.symbol AS unit_symbol, usr.full_name AS user_name
             FROM stock_issues i
             INNER JOIN ambulances a ON a.id = i.ambulance_id
             INNER JOIN products p ON p.id = i.product_id
             INNER JOIN measurement_units u ON u.id = p.unit_id
             INNER JOIN users usr ON usr.id = i.user_id
             WHERE i.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function findAuditsForIssue(int $issueId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT aud.id, aud.action, aud.old_quantity, aud.new_quantity, aud.old_issued_at, aud.new_issued_at,
                    aud.reason, aud.changed_at, usr.full_name AS changed_by_name,
                    oa.code AS old_ambulance_code, na.code AS new_ambulance_code,
                    op.name AS old_product_name, np.name AS new_product_name
             FROM stock_issue_audits aud
             INNER JOIN users usr ON usr.id = aud.changed_by_user_id
             INNER JOIN ambulances oa ON oa.id = aud.old_ambulance_id
             INNER JOIN ambulances na ON na.id = aud.new_ambulance_id
             INNER JOIN products op ON op.id = aud.old_product_id
             INNER JOIN products np ON np.id = aud.new_product_id
             WHERE aud.stock_issue_id = :issue_id
             ORDER BY aud.changed_at DESC, aud.id DESC'
        );
        $stmt->execute(['issue_id' => $issueId]);

        return $stmt->fetchAll();
    }
}
