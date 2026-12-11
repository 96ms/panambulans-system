<?php

declare(strict_types=1);

namespace App\Features\Reports;

use PDO;

final readonly class ReportRepository
{
    public function __construct(private PDO $pdo) {}

    public function monthlyIssues(int $year, int $month): array
    {
        $start = sprintf('%04d-%02d-01 00:00:00', $year, $month);
        $end = date('Y-m-t 23:59:59', strtotime(sprintf('%04d-%02d-01', $year, $month)));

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
            'start_date' => $start,
            'end_date' => $end,
        ]);

        return $stmt->fetchAll();
    }

    public function ambulanceComparison(string $dateFrom, string $dateTo, array $ambulanceIds): array
    {
        $conditions = ['i.is_cancelled = 0', 'i.issued_at >= :date_from', 'i.issued_at <= :date_to'];
        $params = [
            'date_from' => $dateFrom . ' 00:00:00',
            'date_to' => $dateTo . ' 23:59:59',
        ];

        $ambFilterSql = '';
        if ($ambulanceIds !== []) {
            $placeholders = [];
            foreach ($ambulanceIds as $idx => $id) {
                $key = 'amb_' . $idx;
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

    public function detailedIssues(string $dateFrom, string $dateTo, int $productId, int $ambulanceId, int $userId): array
    {
        $conditions = ['i.is_cancelled = 0', 'i.issued_at >= :date_from', 'i.issued_at <= :date_to'];
        $params = [
            'date_from' => $dateFrom . ' 00:00:00',
            'date_to' => $dateTo . ' 23:59:59',
        ];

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

        $where = implode(' AND ', $conditions);
        $stmt = $this->pdo->prepare(
            "SELECT i.id, i.issued_at, i.quantity, a.code AS ambulance_code,
                    p.name AS product_name, u.symbol AS unit_symbol, usr.full_name AS user_name
             FROM stock_issues i
             INNER JOIN ambulances a ON a.id = i.ambulance_id
             INNER JOIN products p ON p.id = i.product_id
             INNER JOIN measurement_units u ON u.id = p.unit_id
             INNER JOIN users usr ON usr.id = i.user_id
             WHERE {$where}
             ORDER BY i.issued_at DESC, i.id DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function cleaningSummary(string $dateFrom, string $dateTo, int $ambulanceId, int $userId): array
    {
        $conditions = ['l.work_date >= :date_from', 'l.work_date <= :date_to'];
        $params = [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];

        if ($ambulanceId > 0) {
            $conditions[] = 'l.ambulance_id = :ambulance_id';
            $params['ambulance_id'] = $ambulanceId;
        }
        if ($userId > 0) {
            $conditions[] = 'l.user_id = :user_id';
            $params['user_id'] = $userId;
        }

        $where = implode(' AND ', $conditions);
        $stmt = $this->pdo->prepare(
            "SELECT u.full_name AS user_name, a.code AS ambulance_code,
                    COUNT(*) AS cleaning_count, SUM(l.duration_minutes) AS total_minutes
             FROM cleaning_logs l
             INNER JOIN users u ON u.id = l.user_id
             INNER JOIN ambulances a ON a.id = l.ambulance_id
             WHERE {$where}
             GROUP BY u.id, u.full_name, a.id, a.code
             ORDER BY u.full_name ASC, a.code ASC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function cleaningDetails(string $dateFrom, string $dateTo, int $ambulanceId, int $userId): array
    {
        $conditions = ['l.work_date >= :date_from', 'l.work_date <= :date_to'];
        $params = [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];

        if ($ambulanceId > 0) {
            $conditions[] = 'l.ambulance_id = :ambulance_id';
            $params['ambulance_id'] = $ambulanceId;
        }
        if ($userId > 0) {
            $conditions[] = 'l.user_id = :user_id';
            $params['user_id'] = $userId;
        }

        $where = implode(' AND ', $conditions);
        $stmt = $this->pdo->prepare(
            "SELECT l.id, l.work_date, l.started_at, l.ended_at, l.ends_next_day, l.duration_minutes,
                    a.code AS ambulance_code, u.full_name AS user_name
             FROM cleaning_logs l
             INNER JOIN ambulances a ON a.id = l.ambulance_id
             INNER JOIN users u ON u.id = l.user_id
             WHERE {$where}
             ORDER BY l.work_date DESC, l.started_at DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
