<?php

declare(strict_types=1);

namespace App\Features\Reports;

use App\Shared\Value\Cast;
use DateTimeImmutable;
use PDO;

final readonly class ReportRepository
{
    public function __construct(private PDO $pdo) {}

    public function monthlyIssues(int $year, int $month): array
    {
        $startDate = DateTimeImmutable::createFromFormat('!Y-m-d', sprintf('%04d-%02d-01', $year, $month));
        if (!$startDate instanceof DateTimeImmutable) {
            return [];
        }

        $stmt = $this->pdo->prepare(
            'SELECT p.id AS product_id, p.name AS product_name, c.name AS category_name,
                    u.symbol AS unit_symbol, SUM(i.quantity) AS total_issued
             FROM stock_issues i
             INNER JOIN products p ON p.id = i.product_id
             INNER JOIN product_categories c ON c.id = p.category_id
             INNER JOIN measurement_units u ON u.id = p.unit_id
             WHERE i.is_cancelled = 0
               AND i.issued_at >= :start_date
               AND i.issued_at <= :end_date
             GROUP BY p.id, p.name, c.name, u.symbol
             ORDER BY p.name ASC'
        );
        $stmt->execute([
            'start_date' => $startDate->format('Y-m-d 00:00:00'),
            'end_date' => $startDate->modify('last day of this month')->format('Y-m-d 23:59:59'),
        ]);

        return $stmt->fetchAll();
    }

    public function ambulanceComparison(string $dateFrom, string $dateTo, array $ambulanceIds): array
    {
        $conditions = ['i.is_cancelled = 0', 'i.issued_at >= :date_from', 'i.issued_at <= :date_to'];
        $params = ['date_from' => $dateFrom . ' 00:00:00', 'date_to' => $dateTo . ' 23:59:59'];

        $ambFilterSql = '';
        if ($ambulanceIds !== []) {
            $placeholders = [];
            foreach ($ambulanceIds as $idx => $id) {
                $key = 'amb_' . (string) $idx;
                $placeholders[] = ':' . $key;
                $params[$key] = $id;
            }
            $ambFilterSql = ' AND i.ambulance_id IN (' . implode(',', $placeholders) . ')';
        }

        $where = implode(' AND ', $conditions) . $ambFilterSql;
        $stmt = $this->pdo->prepare(
            "SELECT a.id AS ambulance_id, a.code AS ambulance_code,
                    p.id AS product_id, p.name AS product_name, u.symbol AS unit_symbol,
                    SUM(i.quantity) AS total_issued
             FROM stock_issues i
             INNER JOIN ambulances a ON a.id = i.ambulance_id
             INNER JOIN products p ON p.id = i.product_id
             INNER JOIN measurement_units u ON u.id = p.unit_id
             WHERE {$where}
             GROUP BY a.id, a.code, p.id, p.name, u.symbol
             ORDER BY p.name ASC, a.code ASC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function detailedIssuesPaginated(
        string $dateFrom,
        string $dateTo,
        int $productId,
        int $ambulanceId,
        int $userId,
        int $page,
        int $perPage,
    ): array {
        $filter = $this->buildIssuesFilter($dateFrom, $dateTo, $productId, $ambulanceId, $userId);

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM stock_issues i WHERE {$filter->where}");
        $countStmt->execute($filter->params);
        $total = Cast::int($countStmt->fetchColumn());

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
            "SELECT i.id, i.issued_at, i.quantity, a.code AS ambulance_code,
                    p.name AS product_name, u.symbol AS unit_symbol, usr.full_name AS user_name
             FROM stock_issues i
             INNER JOIN ambulances a ON a.id = i.ambulance_id
             INNER JOIN products p ON p.id = i.product_id
             INNER JOIN measurement_units u ON u.id = p.unit_id
             INNER JOIN users usr ON usr.id = i.user_id
             WHERE {$filter->where}
             ORDER BY i.issued_at DESC, i.id DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($filter->params as $key => $val) {
            $stmt->bindValue(':' . (string) $key, $val);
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

    public function detailedIssuesForExport(
        string $dateFrom,
        string $dateTo,
        int $productId,
        int $ambulanceId,
        int $userId,
        int $maxRows,
    ): array {
        $filter = $this->buildIssuesFilter($dateFrom, $dateTo, $productId, $ambulanceId, $userId);

        $stmt = $this->pdo->prepare(
            "SELECT i.id, i.issued_at, i.quantity, a.code AS ambulance_code,
                    p.name AS product_name, u.symbol AS unit_symbol, usr.full_name AS user_name
             FROM stock_issues i
             INNER JOIN ambulances a ON a.id = i.ambulance_id
             INNER JOIN products p ON p.id = i.product_id
             INNER JOIN measurement_units u ON u.id = p.unit_id
             INNER JOIN users usr ON usr.id = i.user_id
             WHERE {$filter->where}
             ORDER BY i.issued_at DESC, i.id DESC
             LIMIT :limit"
        );
        foreach ($filter->params as $key => $val) {
            $stmt->bindValue(':' . (string) $key, $val);
        }
        $stmt->bindValue(':limit', $maxRows + 1, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function cleaningSummary(string $dateFrom, string $dateTo, int $ambulanceId, int $userId): array
    {
        $filter = $this->buildCleaningFilter($dateFrom, $dateTo, $ambulanceId, $userId);

        $stmt = $this->pdo->prepare(
            "SELECT u.full_name AS user_name, a.code AS ambulance_code,
                    COUNT(*) AS cleaning_count, SUM(l.duration_minutes) AS total_minutes
             FROM cleaning_logs l
             INNER JOIN users u ON u.id = l.user_id
             INNER JOIN ambulances a ON a.id = l.ambulance_id
             WHERE {$filter->where}
             GROUP BY u.id, u.full_name, a.id, a.code
             ORDER BY u.full_name ASC, a.code ASC"
        );
        $stmt->execute($filter->params);
        return $stmt->fetchAll();
    }

    public function cleaningDetailsPaginated(
        string $dateFrom,
        string $dateTo,
        int $ambulanceId,
        int $userId,
        int $page,
        int $perPage,
    ): array {
        $filter = $this->buildCleaningFilter($dateFrom, $dateTo, $ambulanceId, $userId);

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM cleaning_logs l WHERE {$filter->where}");
        $countStmt->execute($filter->params);
        $total = Cast::int($countStmt->fetchColumn());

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
            "SELECT l.id, l.work_date, l.started_at, l.ended_at, l.ends_next_day, l.duration_minutes,
                    a.code AS ambulance_code, u.full_name AS user_name
             FROM cleaning_logs l
             INNER JOIN ambulances a ON a.id = l.ambulance_id
             INNER JOIN users u ON u.id = l.user_id
             WHERE {$filter->where}
             ORDER BY l.work_date DESC, l.started_at DESC, l.id DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($filter->params as $key => $val) {
            $stmt->bindValue(':' . (string) $key, $val);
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

    private function buildIssuesFilter(string $dateFrom, string $dateTo, int $productId, int $ambulanceId, int $userId): SqlFilter
    {
        $conditions = ['i.is_cancelled = 0', 'i.issued_at >= :date_from', 'i.issued_at <= :date_to'];
        $params = ['date_from' => $dateFrom . ' 00:00:00', 'date_to' => $dateTo . ' 23:59:59'];

        if ($productId > 0) {
            $conditions[] = 'i.product_id = :product_id';
            $params['product_id'] = $productId;
        }
        if ($ambulanceId > 0) {
            $conditions[] = 'i.ambulance_id = :ambulance_id';
            $params['ambulance_id'] = $ambulanceId;
        }
        if ($userId > 0) {
            $conditions[] = 'i.user_id = :user_id';
            $params['user_id'] = $userId;
        }

        return new SqlFilter(implode(' AND ', $conditions), $params);
    }

    private function buildCleaningFilter(string $dateFrom, string $dateTo, int $ambulanceId, int $userId): SqlFilter
    {
        $conditions = ['l.work_date >= :date_from', 'l.work_date <= :date_to'];
        $params = ['date_from' => $dateFrom, 'date_to' => $dateTo];

        if ($ambulanceId > 0) {
            $conditions[] = 'l.ambulance_id = :ambulance_id';
            $params['ambulance_id'] = $ambulanceId;
        }
        if ($userId > 0) {
            $conditions[] = 'l.user_id = :user_id';
            $params['user_id'] = $userId;
        }

        return new SqlFilter(implode(' AND ', $conditions), $params);
    }
}
