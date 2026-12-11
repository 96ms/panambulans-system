<?php

declare(strict_types=1);

namespace App\Features\CleaningLogs;

use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\AppConfig;
use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use Throwable;

final readonly class CleaningLogHandler
{
    public function __construct(
        private PDO $pdo,
        private AppConfig $config,
        private DurationCalculator $durationCalculator,
    ) {
    }

    public function create(AuthenticatedUser $actor, CleaningLogInput $input): array
    {
        $validated = $this->validateAndResolve($input, null);
        if ($validated['errors'] !== []) {
            return $validated['errors'];
        }

        $this->pdo->beginTransaction();
        try {
            $insert = $this->pdo->prepare(
                'INSERT INTO cleaning_logs (ambulance_id, user_id, work_date, started_at, ended_at, ends_next_day, duration_minutes, notes)
                 VALUES (:ambulance_id, :user_id, :work_date, :started_at, :ended_at, :ends_next_day, :duration, :notes)'
            );
            $insert->execute([
                'ambulance_id' => $input->ambulanceId,
                'user_id' => $actor->id,
                'work_date' => $input->workDate,
                'started_at' => $validated['started_time'],
                'ended_at' => $validated['ended_time'],
                'ends_next_day' => $input->endsNextDay ? 1 : 0,
                'duration' => $validated['duration_minutes'],
                'notes' => $input->notes !== '' ? $input->notes : null,
            ]);

            $logId = (int) $this->pdo->lastInsertId();
            $this->insertItems($logId, $validated['resolved_tasks']);

            $this->pdo->commit();
            return [];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function update(AuthenticatedUser $actor, int $logId, CleaningLogInput $input): array
    {
        $existingStmt = $this->pdo->prepare('SELECT * FROM cleaning_logs WHERE id = :id LIMIT 1');
        $existingStmt->execute(['id' => $logId]);
        $existing = $existingStmt->fetch();

        if (!is_array($existing)) {
            return ['Karta sprzątania nie istnieje'];
        }

        if (!$actor->isAdmin() && ((int) $existing['user_id']) !== $actor->id) {
            return ['Brak uprawnień do edycji tej karty sprzątania'];
        }

        $oldItemsStmt = $this->pdo->prepare(
            'SELECT task_id, section_name_snapshot, task_name_snapshot FROM cleaning_log_items WHERE cleaning_log_id = :id ORDER BY id ASC'
        );
        $oldItemsStmt->execute(['id' => $logId]);
        $oldItems = $oldItemsStmt->fetchAll();

        $existingTaskIds = array_map(
            static fn (array $row): int => (int) $row['task_id'],
            $oldItems
        );

        $validated = $this->validateAndResolve($input, (int) $existing['ambulance_id'], $existingTaskIds);
        if ($validated['errors'] !== []) {
            return $validated['errors'];
        }

        $oldSnapshot = [
            'ambulance_id' => (int) $existing['ambulance_id'],
            'work_date' => (string) $existing['work_date'],
            'started_at' => (string) $existing['started_at'],
            'ended_at' => (string) $existing['ended_at'],
            'ends_next_day' => ((int) $existing['ends_next_day']) === 1,
            'duration_minutes' => (int) $existing['duration_minutes'],
            'notes' => (string) ($existing['notes'] ?? ''),
            'tasks' => array_map(
                static fn (array $row): string => (string) $row['section_name_snapshot'] . ': ' . (string) $row['task_name_snapshot'],
                $oldItems
            ),
        ];

        $newSnapshot = [
            'ambulance_id' => $input->ambulanceId,
            'work_date' => $input->workDate,
            'started_at' => $validated['started_time'],
            'ended_at' => $validated['ended_time'],
            'ends_next_day' => $input->endsNextDay,
            'duration_minutes' => $validated['duration_minutes'],
            'notes' => $input->notes,
            'tasks' => array_map(
                static fn (array $row): string => (string) $row['section_name'] . ': ' . (string) $row['task_name'],
                $validated['resolved_tasks']
            ),
        ];

        $this->pdo->beginTransaction();
        try {
            $update = $this->pdo->prepare(
                'UPDATE cleaning_logs
                 SET ambulance_id = :ambulance_id, work_date = :work_date, started_at = :started_at,
                     ended_at = :ended_at, ends_next_day = :ends_next_day, duration_minutes = :duration, notes = :notes
                 WHERE id = :id'
            );
            $update->execute([
                'ambulance_id' => $input->ambulanceId,
                'work_date' => $input->workDate,
                'started_at' => $validated['started_time'],
                'ended_at' => $validated['ended_time'],
                'ends_next_day' => $input->endsNextDay ? 1 : 0,
                'duration' => $validated['duration_minutes'],
                'notes' => $input->notes !== '' ? $input->notes : null,
                'id' => $logId,
            ]);

            $deleteItems = $this->pdo->prepare('DELETE FROM cleaning_log_items WHERE cleaning_log_id = :id');
            $deleteItems->execute(['id' => $logId]);
            $this->insertItems($logId, $validated['resolved_tasks']);

            $audit = $this->pdo->prepare(
                'INSERT INTO cleaning_log_audits (cleaning_log_id, changed_by_user_id, previous_payload_json, new_payload_json)
                 VALUES (:log_id, :user_id, :prev_json, :new_json)'
            );
            $audit->execute([
                'log_id' => $logId,
                'user_id' => $actor->id,
                'prev_json' => json_encode($oldSnapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'new_json' => json_encode($newSnapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ]);

            $this->pdo->commit();
            return [];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function validateAndResolve(CleaningLogInput $input, ?int $existingAmbulanceId, array $existingTaskIds = []): array
    {
        $errors = [];

        $ambStmt = $this->pdo->prepare('SELECT id, is_active FROM ambulances WHERE id = :id LIMIT 1');
        $ambStmt->execute(['id' => $input->ambulanceId]);
        $amb = $ambStmt->fetch();
        if (!is_array($amb) || ($existingAmbulanceId !== $input->ambulanceId && ((int) $amb['is_active']) !== 1)) {
            $errors[] = 'Wybierz aktywny ambulans.';
        }

        $parsedDate = DateTimeImmutable::createFromFormat('Y-m-d', $input->workDate);
        if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $input->workDate) {
            $errors[] = 'Podaj poprawną datę sprzątania';
        }

        $durationMinutes = 0;
        try {
            $durationMinutes = $this->durationCalculator->calculateMinutes(
                $input->startedAt,
                $input->endedAt,
                $input->endsNextDay
            );
        } catch (InvalidArgumentException $e) {
            $errors[] = $e->getMessage();
        }

        if (mb_strlen($input->notes, 'UTF-8') > $this->config->longTextMaxLength) {
            $errors[] = sprintf('Uwagi mogą mieć maks %d znaków', $this->config->longTextMaxLength);
        }

        $resolvedTasks = [];
        if ($input->selectedTaskIds === []) {
            $errors[] = 'Zaznacz przynajmniej jedną wykonaną czynność sprzątania';
        } else {
            $placeholders = implode(',', array_fill(0, count($input->selectedTaskIds), '?'));
            $stmt = $this->pdo->prepare(
                "SELECT t.id, t.section_id, t.name AS task_name, t.is_active AS task_active,
                        s.name AS section_name, s.is_active AS section_active
                 FROM cleaning_tasks t
                 INNER JOIN cleaning_sections s ON s.id = t.section_id
                 WHERE t.id IN ({$placeholders})"
            );
            $stmt->execute($input->selectedTaskIds);
            $resolvedTasks = $stmt->fetchAll();

            if (count($resolvedTasks) !== count($input->selectedTaskIds)) {
                $errors[] = 'Wybrano nieprawidłową czynność sprzątania';
            } else {
                foreach ($resolvedTasks as $task) {
                    $taskId = (int) $task['id'];
                    $isAlreadySelected = in_array($taskId, $existingTaskIds, true);
                    if (!$isAlreadySelected && (((int) $task['task_active']) !== 1 || ((int) $task['section_active']) !== 1)) {
                        $errors[] = 'Wybrano nieaktywną czynność sprzątania';
                        break;
                    }
                }
            }
        }

        $startedNorm = substr(trim($input->startedAt), 0, 5) . ':00';
        $endedNorm = substr(trim($input->endedAt), 0, 5) . ':00';

        return [
            'errors' => $errors,
            'duration_minutes' => $durationMinutes,
            'started_time' => $startedNorm,
            'ended_time' => $endedNorm,
            'resolved_tasks' => $resolvedTasks,
        ];
    }

    private function insertItems(int $logId, array $resolvedTasks): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO cleaning_log_items (cleaning_log_id, task_id, section_name_snapshot, task_name_snapshot)
             VALUES (:log_id, :task_id, :sec_name, :task_name)'
        );
        foreach ($resolvedTasks as $task) {
            $stmt->execute([
                'log_id' => $logId,
                'task_id' => (int) $task['id'],
                'sec_name' => (string) $task['section_name'],
                'task_name' => (string) $task['task_name'],
            ]);
        }
    }
}