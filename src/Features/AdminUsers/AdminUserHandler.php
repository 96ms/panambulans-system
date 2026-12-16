<?php

declare(strict_types=1);

namespace App\Features\AdminUsers;

use App\Shared\Config\AppConfig;
use App\Shared\Config\UserRole;
use App\Shared\Security\PasswordHasher;
use App\Shared\Security\PasswordPolicyValidator;
use App\Shared\Value\Cast;
use PDOException;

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
            $errors[] = 'Ten login albo adres e-mail jest już zajęty.';
        }

        $errors = array_merge(
            $errors,
            $this->policyValidator->validate($password, [$username, $email, $fullName])
        );

        if ($errors !== [] || $role === null) {
            return $errors;
        }

        try {
            $this->repository->create(
                $username,
                $email,
                $fullName,
                $this->hasher->hash($password),
                $role,
                $mustChangePassword,
            );
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                return ['Ten login albo adres e-mail jest już zajęty.'];
            }
            throw $exception;
        }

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
            return ['Nie znaleziono takiego konta.'];
        }

        $errors = $this->validateBaseFields($username, $email, $fullName, $roleRaw);
        $role = UserRole::tryFrom($roleRaw);

        if ($actorUserId === $targetUserId && !$isActive) {
            $errors[] = 'Nie możesz dezaktywować własnego konta.';
        }

        if ($actorUserId === $targetUserId && $role !== UserRole::Admin) {
            $errors[] = 'Nie możesz odebrać sobie uprawnień administratora.';
        }

        if ($this->repository->existsUsernameOrEmail($username, $email, $targetUserId)) {
            $errors[] = 'Login lub adres e-mail jest już przypisany do innego konta.';
        }

        if ($errors !== [] || $role === null) {
            return $errors;
        }

        try {
            $this->repository->update($targetUserId, $username, $email, $fullName, $role, $isActive);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                return ['Login lub adres e-mail jest już przypisany do innego konta.'];
            }
            throw $exception;
        }

        return [];
    }

    public function resetPassword(int $targetUserId, string $temporaryPassword, ?int $actorUserId = null): array
    {
        if ($actorUserId !== null && $actorUserId === $targetUserId) {
            return ['Aby zmienić własne hasło, użyj zakładki „Zmiana hasła”.'];
        }

        $existing = $this->repository->findById($targetUserId);
        if ($existing === null) {
            return ['Nie znaleziono konta użytkownika.'];
        }

        $errors = $this->policyValidator->validate(
            $temporaryPassword,
            [
                Cast::string($existing['username'] ?? ''),
                Cast::string($existing['email'] ?? ''),
                Cast::string($existing['full_name'] ?? ''),
            ]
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
                'Login musi mieć od %d do %d znaków: litery, cyfry lub znaki: ., _, -.',
                $this->config->usernameMinLength,
                $this->config->usernameMaxLength
            );
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email, 'UTF-8') > $this->config->emailMaxLength) {
            $errors[] = 'Podaj poprawny adres e-mail.';
        }

        $fullNameLen = mb_strlen($fullName, 'UTF-8');
        if ($fullNameLen < $this->config->fullNameMinLength || $fullNameLen > $this->config->fullNameMaxLength) {
            $errors[] = sprintf(
                'Imię i nazwisko musi mieć od %d do %d znaków.',
                $this->config->fullNameMinLength,
                $this->config->fullNameMaxLength
            );
        }

        if (UserRole::tryFrom($roleRaw) === null) {
            $errors[] = 'Wybrano nieprawidłową rolę.';
        }

        return $errors;
    }
}
