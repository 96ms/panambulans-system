<?php

declare(strict_types=1);

namespace App\Features\Auth\ChangePassword;

use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Auth\SessionManager;
use App\Shared\Security\PasswordHasher;
use App\Shared\Security\PasswordPolicyValidator;

final readonly class ChangePasswordHandler
{
    public function __construct(
        private ChangePasswordRepository $repository,
        private PasswordHasher $hasher,
        private PasswordPolicyValidator $policyValidator,
        private SessionManager $session,
    ) {}

    public function handle(AuthenticatedUser $user, ChangePasswordInput $input): array
    {
        $errors = [];
        $currentHash = $this->repository->getPasswordHash($user->id);

        if ($currentHash === null || !$this->hasher->verify($input->currentPassword, $currentHash)) {
            $errors[] = 'Aktualne hasło jest nieprawidłowe.';
        }

        if ($input->newPassword !== $input->confirmPassword) {
            $errors[] = 'Nowe hasło i jego potwierdzenie muszą być identyczne.';
        }

        if ($input->newPassword !== '' && $input->currentPassword === $input->newPassword) {
            $errors[] = 'Nowe hasło musi różnić się od aktualnego.';
        }

        $errors = array_merge(
            $errors,
            $this->policyValidator->validate($input->newPassword, [$user->username, $user->email, $user->fullName])
        );

        if ($errors !== []) {
            return $errors;
        }

        $newVersion = $this->repository->updatePassword($user->id, $this->hasher->hash($input->newPassword));
        $this->session->updateSessionVersion($newVersion);

        return [];
    }
}
