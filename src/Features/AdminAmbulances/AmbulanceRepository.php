<?php

declare(strict_types=1);

namespace App\Features\AdminAmbulances;

use PDO;

final readonly class AmbulanceRepository
{
    public function __construct(private PDO $pdo) {}

    public function findAll(): array
    {
        $stmt = $this->pdo->query('SELECT id, code, registration_number, is_active, created_at FROM ambulances ORDER BY is_active DESC, code ASC');
        return $stmt !== false ? $stmt->fetchAll() : [];
    }

    public function findActive(): array
    {
        $stmt = $this->pdo->query('SELECT id, code, registration_number, is_active FROM ambulances WHERE is_active = 1 ORDER BY code ASC');
        return $stmt !== false ? $stmt->fetchAll() : [];
    }

    public function findActiveOrId(int $id): array
    {
        if ($id <= 0) {
            return $this->findActive();
        }

        $stmt = $this->pdo->prepare(
            'SELECT id, code, registration_number, is_active
             FROM ambulances
             WHERE is_active = 1 OR id = :id
             ORDER BY is_active DESC, code ASC'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, code, registration_number, is_active FROM ambulances WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function existsCode(string $code, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM ambulances WHERE code = :code';
        $params = ['code' => $code];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }
        $stmt = $this->pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return $stmt->fetch() !== false;
    }

    public function create(string $code, ?string $registrationNumber): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO ambulances (code, registration_number, is_active) VALUES (:code, :reg, 1)');
        $stmt->execute([
            'code' => $code,
            'reg' => $registrationNumber !== '' ? $registrationNumber : null,
        ]);
    }

    public function update(int $id, string $code, ?string $registrationNumber, bool $isActive): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE ambulances SET code = :code, registration_number = :reg, is_active = :active WHERE id = :id'
        );
        $stmt->execute([
            'code' => $code,
            'reg' => $registrationNumber !== '' ? $registrationNumber : null,
            'active' => $isActive ? 1 : 0,
            'id' => $id,
        ]);
    }
}
