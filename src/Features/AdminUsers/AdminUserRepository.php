<?php

declare(strict_types=1);

namespace App\Features\AdminUsers;

use App\Shared\Config\UserRole;
use PDO;

final readonly class AdminUserRepository
{
    public function __construct(private PDO $pdo) {}

    public function findAll(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, username, email, full_name, role, is_active, must_change_password, created_at
             FROM users
             ORDER BY is_active DESC, full_name ASC'
        );

        return $stmt !== false ? $stmt->fetchAll() : [];
    }

    public function findAllForFilter(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, full_name
             FROM users
             ORDER BY full_name ASC'
        );

        return $stmt !== false ? $stmt->fetchAll() : [];
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, username, email, full_name, role, is_active, must_change_password
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function existsUsernameOrEmail(string $username, string $email, ?int $excludeUserId = null): bool
    {
        $sql = 'SELECT id FROM users WHERE (username = :username OR email = :email)';
        $params = [
            'username' => $username,
            'email' => mb_strtolower($email, 'UTF-8'),
        ];

        if ($excludeUserId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeUserId;
        }

        $stmt = $this->pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetch() !== false;
    }

    public function create(
        string $username,
        string $email,
        string $fullName,
        string $passwordHash,
        UserRole $role,
        bool $mustChangePassword,
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (username, email, full_name, password_hash, role, is_active, must_change_password)
             VALUES (:username, :email, :full_name, :password_hash, :role, 1, :must_change)'
        );
        $stmt->execute([
            'username' => $username,
            'email' => mb_strtolower($email, 'UTF-8'),
            'full_name' => $fullName,
            'password_hash' => $passwordHash,
            'role' => $role->value,
            'must_change' => $mustChangePassword ? 1 : 0,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $username, string $email, string $fullName, UserRole $role, bool $isActive): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET username = :username,
                 email = :email,
                 full_name = :full_name,
                 role = :role,
                 is_active = :is_active,
                 session_version = session_version + 1
             WHERE id = :id'
        );
        $stmt->execute([
            'username' => $username,
            'email' => mb_strtolower($email, 'UTF-8'),
            'full_name' => $fullName,
            'role' => $role->value,
            'is_active' => $isActive ? 1 : 0,
            'id' => $id,
        ]);
    }

    public function resetPassword(int $id, string $passwordHash): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET password_hash = :password_hash,
                 must_change_password = 1,
                 session_version = session_version + 1
             WHERE id = :id'
        );
        $stmt->execute([
            'password_hash' => $passwordHash,
            'id' => $id,
        ]);
    }
}
