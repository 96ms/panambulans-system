<?php

declare(strict_types=1);

namespace App\Features\CleaningLogs;

use App\Shared\Value\Cast;
use PDO;

final readonly class CleaningLogRepository
{
    public function __construct(private PDO $pdo) {}

    public function getActiveChecklistGrouped(): array
    {
        return $this->getChecklistIncludingTaskIds([]);
    }

    public function getChecklistIncludingTaskIds(array $selectedTaskIds): array
    {
        $normalizedIds = array_values(array_unique(array_filter(
            array_map(static fn(mixed $id): int => is_numeric($id) ? (int) $id : 0, $selectedTaskIds),
            static fn(int $id): bool => $id > 0,
        )));

        if ($normalizedIds === []) {
            $secStmt = $this->pdo->query(
                'SELECT id, name, description, is_required, sort_order, is_active FROM cleaning_sections WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
            );
            $sections = $secStmt !== false ? $secStmt->fetchAll() : [];

            $taskStmt = $this->pdo->query(
                'SELECT id, section_id, name, is_periodic, sort_order, is_active FROM cleaning_tasks WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
            );
            $tasks = $taskStmt !== false ? $taskStmt->fetchAll() : [];
        } else {
            $placeholders = implode(',', array_fill(0, count($normalizedIds), '?'));
            $secStmt = $this->pdo->prepare(
                "SELECT DISTINCT s.id, s.name, s.description, s.is_required, s.sort_order, s.is_active
                 FROM cleaning_sections s
                 LEFT JOIN cleaning_tasks t ON t.section_id = s.id
                 WHERE s.is_active = 1 OR t.id IN ({$placeholders})
                 ORDER BY s.sort_order ASC, s.id ASC"
            );
            $secStmt->execute($normalizedIds);
            $sections = $secStmt->fetchAll();

            $taskStmt = $this->pdo->prepare(
                "SELECT id, section_id, name, is_periodic, sort_order, is_active
                 FROM cleaning_tasks
                 WHERE is_active = 1 OR id IN ({$placeholders})
                 ORDER BY sort_order ASC, id ASC"
            );
            $taskStmt->execute($normalizedIds);
            $tasks = $taskStmt->fetchAll();
        }

        $grouped = [];
        foreach ($sections as $section) {
            $secRow = Cast::row($section);
            $grouped[Cast::int($secRow['id'] ?? 0)] = ['section' => $secRow, 'tasks' => []];
        }
        foreach ($tasks as $task) {
            $taskRow = Cast::row($task);
            $secId = Cast::int($taskRow['section_id'] ?? 0);
            if (isset($grouped[$secId])) {
                $grouped[$secId]['tasks'][] = $taskRow;
            }
        }

        return array_values($grouped);
    }

    public function listLogs(?int $onlyUserId, int $page, int $perPage): array
    {
        $where = $onlyUserId !== null ? 'WHERE l.user_id = :user_id' : '';
        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM cleaning_logs l {$where}");
        if ($onlyUserId !== null) {
            $countStmt->bindValue(':user_id', $onlyUserId, PDO::PARAM_INT);
        }
        $countStmt->execute();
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
            "SELECT l.id, l.user_id, l.work_date, l.started_at, l.ended_at, l.ends_next_day, l.duration_minutes, l.notes,
                    a.code AS ambulance_code, u.full_name AS user_name
             FROM cleaning_logs l
             INNER JOIN ambulances a ON a.id = l.ambulance_id
             INNER JOIN users u ON u.id = l.user_id
             {$where}
             ORDER BY l.work_date DESC, l.started_at DESC, l.id DESC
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
            'SELECT l.id, l.ambulance_id, l.user_id, l.work_date, l.started_at, l.ended_at,
                    l.ends_next_day, l.duration_minutes, l.notes,
                    a.code AS ambulance_code, u.full_name AS user_name
             FROM cleaning_logs l
             INNER JOIN ambulances a ON a.id = l.ambulance_id
             INNER JOIN users u ON u.id = l.user_id
             WHERE l.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function findSelectedTaskIds(int $logId): array
    {
        $stmt = $this->pdo->prepare('SELECT task_id FROM cleaning_log_items WHERE cleaning_log_id = :id');
        $stmt->execute(['id' => $logId]);

        $ids = [];
        foreach ($stmt->fetchAll() as $row) {
            $item = Cast::row($row);
            $ids[] = Cast::int($item['task_id'] ?? 0);
        }
        return $ids;
    }

    public function findAudits(int $logId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT aud.id, aud.previous_payload_json, aud.new_payload_json, aud.changed_at,
                    u.full_name AS changed_by_name
             FROM cleaning_log_audits aud
             INNER JOIN users u ON u.id = aud.changed_by_user_id
             WHERE aud.cleaning_log_id = :id
             ORDER BY aud.changed_at DESC, aud.id DESC'
        );
        $stmt->execute(['id' => $logId]);
        return $stmt->fetchAll();
    }
}
