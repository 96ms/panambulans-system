<?php

declare(strict_types=1);

namespace App\Shared\Auth;

use App\Shared\Config\UserRole;
use App\Shared\Database\ConnectionProvider;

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

        $role = UserRole::tryFrom((string) $row['role']);
        if ($role === null) {
            return null;
        }

        return new AuthenticatedUser(
            id: (int) $row['id'],
            username: (string) $row['username'],
            email: (string) $row['email'],
            fullName: (string) $row['full_name'],
            role: $role,
            mustChangePassword: ((int) $row['must_change_password']) === 1,
            sessionVersion: (int) $row['session_version'],
        );
    }
}