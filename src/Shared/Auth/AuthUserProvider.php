<?php

declare(strict_types=1);

namespace App\Shared\Auth;

use App\Shared\Config\UserRole;
use App\Shared\Database\ConnectionProvider;
use App\Shared\Value\Cast;

final readonly class AuthUserProvider
{
    public function __construct(private ConnectionProvider $db) {}

    public function findActiveById(int $id): ?AuthenticatedUser
    {
        $stmt = $this->db->pdo()->prepare(
            'SELECT id, username, email, full_name, role, must_change_password, session_version
             FROM users
             WHERE id = :id AND is_active = 1
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }

        $role = UserRole::tryFrom(Cast::string($row['role'] ?? ''));
        if ($role === null) {
            return null;
        }

        return new AuthenticatedUser(
            id: Cast::int($row['id'] ?? 0),
            username: Cast::string($row['username'] ?? ''),
            email: Cast::string($row['email'] ?? ''),
            fullName: Cast::string($row['full_name'] ?? ''),
            role: $role,
            mustChangePassword: Cast::int($row['must_change_password'] ?? 0) === 1,
            sessionVersion: Cast::int($row['session_version'] ?? 0),
        );
    }
}
