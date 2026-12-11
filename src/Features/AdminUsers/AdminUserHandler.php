<?php

declare(strict_types=1);

namespace App\Features\AdminUsers;

use App\Shared\Config\AppConfig;
use App\Shared\Config\UserRole;
use App\Shared\Security\PasswordHasher;
use App\Shared\Security\PasswordPolicyValidator;

final readonly class AdminUserHandler
{
    public function __construct(
        private AppConfig $config,
        private AdminUserRepository $repository,
        private PasswordHasher $hasher,
        private PasswordPolicyValidator $policyValidator,
    ) {}

    public function createUser(
        string $username,
        string $email,
        string $fullName,
        string $roleRaw,
        string $password,
        bool $mustChangePassword,
    ): array {
        $errors = $this->validateBaseFields($username, $email, $fullName, $roleRaw);
        $role = UserRole::tryFrom($roleRaw);

        if ($this->repository->existsUsernameOrEmail($username, $email)) {
            $errors[] = 'ten login albo adres email jest juz zajety';
        }

        $errors = array_merge(
            $errors,
            $this->policyValidator->validate($password, [$username, $email, $fullName])
        );

        if ($errors !== [] || $role === null) {
            return $errors;
        }

        $this->repository->create(
            $username,
            $email,
            $fullName,
            $this->hasher->hash($password),
            $role,
            $mustChangePassword,
        );

        return [];
    }

    public function updateUser(
        int $actorUserId,
        int $targetUserId,
        string $username,
        string $email,
        string $fullName,
        string $roleRaw,
        bool $isActive,
    ): array {
        $existing = $this->repository->findById($targetUserId);
        if ($existing === null) {
            return ['nie znaleziono takiego konta'];
        }

        $errors = $this->validateBaseFields($username, $email, $fullName, $roleRaw);
        $role = UserRole::tryFrom($roleRaw);

        if ($actorUserId === $targetUserId && (!$isActive || $role !== UserRole::Admin)) {
            $errors[] = 'nie mozesz sobie zabrac permsow administratora';
        }

        if ($this->repository->existsUsernameOrEmail($username, $email, $targetUserId)) {
            $errors[] = 'login lub adres email jest juz przypisany do innego konta';
        }

        if ($errors !== [] || $role === null) {
            return $errors;
        }

        $this->repository->update($targetUserId, $username, $email, $fullName, $role, $isActive);
        return [];
    }

    public function resetPassword(int $targetUserId, string $temporaryPassword): array
    {
        $existing = $this->repository->findById($targetUserId);
        if ($existing === null) {
            return ['nie znaleziono konta uzytkownika'];
        }

        $errors = $this->policyValidator->validate(
            $temporaryPassword,
            [(string) $existing['username'], (string) $existing['email'], (string) $existing['full_name']]
        );
        if ($errors !== []) {
            return $errors;
        }

        $this->repository->resetPassword($targetUserId, $this->hasher->hash($temporaryPassword));
        return [];
    }

    private function validateBaseFields(string $username, string $email, string $fullName, string $roleRaw): array
    {
        $errors = [];
        $pattern = sprintf('/^[a-zA-Z0-9._-]{%d,%d}$/', $this->config->usernameMinLength, $this->config->usernameMaxLength);

        if (preg_match($pattern, $username) !== 1) {
            $errors[] = sprintf(
                'login musi miec od %d do %d znaków: litery, cyfry lub znaki: ., _, -',
                $this->config->usernameMinLength,
                $this->config->usernameMaxLength
            );
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email, 'UTF-8') > $this->config->emailMaxLength) {
            $errors[] = 'podaj poprawny adres emai';
        }

        $fullNameLen = mb_strlen($fullName, 'UTF-8');
        if ($fullNameLen < $this->config->fullNameMinLength || $fullNameLen > $this->config->fullNameMaxLength) {
            $errors[] = sprintf(
                'imie i nazwisko musi miec od %d do %d znakow',
                $this->config->fullNameMinLength,
                $this->config->fullNameMaxLength
            );
        }

        if (UserRole::tryFrom($roleRaw) === null) {
            $errors[] = 'wybrano nieprawidlową rolę';
        }

        return $errors;
    }
}
