<?php


declare(strict_types=1);

namespace App\Shared\Auth;

final readonly class AuthGuard
{
    public function __construct(
        private SessionManager $session,
        private AuthUserProvider $userProvider,
    ) {}

    public function resolveCurrentUser(): ?AuthenticatedUser
    {
        $userId = $this->session->userId();
        if ($userId === null) {
            return null;
        }

        if ($this->session->isIdleExpired()) {
            $this->session->logout();
            return null;
        }

        $user = $this->userProvider->findActiveById($userId);
        if (!$user instanceof \App\Shared\Auth\AuthenticatedUser || $user->sessionVersion !== $this->session->sessionVersion()) {
            $this->session->logout();
            return null;
        }

        $this->session->touchActivity();
        return $user;
    }
}
