<?php

declare(strict_types=1);

namespace App\Shared\Auth;

final readonly class AuthGuard
{
    public function __construct(
        private SessionManager $session,
        private AuthUserProvider $userProvider,
    ) {}

    public function resolve(): AuthResolution
    {
        $userId = $this->session->userId();
        if ($userId === null) {
            return new AuthResolution(null, false);
        }

        if ($this->session->isIdleExpired()) {
            $this->session->invalidate();
            return new AuthResolution(null, true);
        }

        $user = $this->userProvider->findActiveById($userId);
        if (!$user instanceof AuthenticatedUser || $user->sessionVersion !== $this->session->sessionVersion()) {
            $this->session->invalidate();
            return new AuthResolution(null, true);
        }

        $this->session->touchActivity();
        return new AuthResolution($user, false);
    }

    public function resolveCurrentUser(): ?AuthenticatedUser
    {
        return $this->resolve()->user;
    }
}
