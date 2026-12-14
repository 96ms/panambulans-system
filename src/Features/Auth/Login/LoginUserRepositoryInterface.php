<?php

declare(strict_types=1);

namespace App\Features\Auth\Login;

interface LoginUserRepositoryInterface
{
    public function findByIdentifier(string $identifier): ?array;

    public function updatePasswordHash(int $userId, string $newHash): void;
}
