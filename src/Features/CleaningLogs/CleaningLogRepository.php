<?php

declare(strict_types=1);

namespace App\Features\CleaningLogs;

use PDO;

final readonly class CleaningLogRepository
{
    public function __construct(private PDO $pdo) {}

    public function getActiveChecklistGrouped(): array
    {
        $secStmt = $this->pdo->query(
            'SELECT id, name, description, is_required, sort_order
             FROM cleaning_sections
             WHERE is_active = 1
             ORDER BY sort_order ASC, id ASC'
        );
        $sections = $secStmt !== false ? $secStmt->fetchAll() : [];

        $taskStmt = $this->pdo->query(
            'SELECT id, section_id, name, is_periodic, sort_order
             FROM cleaning_tasks
             WHERE is_active = 1
             ORDER BY sort_order ASC, id ASC'
        );
        $tasks = $taskStmt !== false ? $taskStmt->fetchAll() : [];

        $grouped = [];
        foreach ($sections as $section) {
            $secId = (int) $section['id'];
            $grouped[$secId] = [
                'section' => $section,
                'tasks' => [],
            ];
        }

        foreach ($tasks as $task) {
            $secId = (int) $task['section_id'];
            if (isset($grouped[$secId])) {
                $grouped[$secId]['tasks'][] = $task;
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
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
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
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
        ];
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT l.*, a.code AS ambulance_code, u.full_name AS user_name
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
        $rows = $stmt->fetchAll();

        $ids = [];
        foreach ($rows as $row) {
            $ids[] = (int) $row['task_id'];
        }

        return $ids;
    }

    public function findAudits(int $logId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT aud.*, u.full_name AS changed_by_name
             FROM cleaning_log_audits aud
             INNER JOIN users u ON u.id = aud.changed_by_user_id
             WHERE aud.cleaning_log_id = :id
             ORDER BY aud.changed_at DESC, aud.id DESC'
        );
        $stmt->execute(['id' => $logId]);
        return $stmt->fetchAll();
    }
}
