<?php

declare(strict_types=1);

namespace App\Features\Auth\ChangePassword;

use App\Shared\Value\Cast;
use PDO;

final readonly class ChangePasswordRepository
{
    public function __construct(private PDO $pdo) {}

    public function getPasswordHash(int $userId): ?string
    {
        $stmt = $this->pdo->prepare('SELECT password_hash FROM users WHERE id = :id AND is_active = 1 LIMIT 1');
        $stmt->execute(['id' => $userId]);
        $row = $stmt->fetch();

        return is_array($row) ? Cast::string($row['password_hash'] ?? '') : null;
    }

    public function updatePassword(int $userId, string $newHash): int
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET password_hash = :hash, must_change_password = 0, session_version = session_version + 1
             WHERE id = :id'
        );
        $stmt->execute(['hash' => $newHash, 'id' => $userId]);

        $versionStmt = $this->pdo->prepare('SELECT session_version FROM users WHERE id = :id LIMIT 1');
        $versionStmt->execute(['id' => $userId]);
        $row = $versionStmt->fetch();

        return is_array($row) ? Cast::int($row['session_version'] ?? 1, 1) : 1;
    }
}
