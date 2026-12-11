<?php

declare(strict_types=1);

namespace App\Shared\Auth;

use App\Shared\Config\UserRole;

final readonly class AuthenticatedUser
{
    public function __construct(
        public int $id,
        public string $username,
        public string $email,
        public string $fullName,
        public UserRole $role,
        public bool $mustChangePassword,
        public int $sessionVersion,
    ) {}
    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isStorekeeper(): bool
    {
        return $this->role === UserRole::Storekeeper;
    }

    public function isCleaner(): bool
    {
        return $this->role === UserRole::Cleaner;
    }
}
