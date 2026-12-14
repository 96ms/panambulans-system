<?php

declare(strict_types=1);

namespace App\Features\Auth\Login;

use PDO;

final readonly class LoginRepository implements LoginUserRepositoryInterface
{
    public function __construct(private PDO $pdo) {}

    public function findByIdentifier(string $identifier): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, username, email, full_name, password_hash, role, is_active, must_change_password, session_version
             FROM users
             WHERE username = :username_val OR email = :email_val
             LIMIT 1'
        );
        $stmt->execute([
            'username_val' => $identifier,
            'email_val' => mb_strtolower($identifier, 'UTF-8'),
        ]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function updatePasswordHash(int $userId, string $newHash): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $stmt->execute(['hash' => $newHash, 'id' => $userId]);
    }
}
