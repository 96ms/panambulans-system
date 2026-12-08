<?php

declare(strict_types=1);

namespace App\Features\Auth\ChangePassword;

use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Auth\SessionManager;
use App\Shared\Security\PasswordHasher;
use App\Shared\Security\PasswordPolicyValidator;

final readonly class ChangePasswordHandler {
    public function __construct(
        private ChangePasswordRepository $repository,
        private PasswordHasher $hasher,
        private PasswordPolicyValidator $policyValidator,
        private SessionManager $session,
    ) {

    }

    public function handle(AuthenticatedUser $user, ChangePasswordInput $input): array {
        $errors = [];
        $currentHash = $this->repository->getPasswordHash($user->id);

        if ($currentHash === null || !$this->hasher->verify($input->currentPassword, $currentHash)) {
            $errors[] = 'aktualne haslo nieprawidlowe';
        }

        if ($input->newPassword !== $input->confirmPassword) {
            $errors[] = 'nowe haslo i jego confirm muszą byc takie same';
        }

        if ($input->currentPassword === $input->newPassword) {
            $errors[] = 'nowe haslo musi byc inne od tego aktualnego';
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