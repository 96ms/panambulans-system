<?php

declare(strict_types=1);

namespace App\Features\Auth\Login;

use App\Shared\Auth\SessionManager;
use App\Shared\Config\AppConfig;
use App\Shared\Security\CsrfTokenManager;
use App\Shared\Security\FileRateLimiter;
use App\Shared\Security\PasswordHasher;

final readonly class LoginHandler
{
    public function __construct(
        private AppConfig $config,
        private LoginUserRepositoryInterface $repository,
        private PasswordHasher $passwordHasher,
        private FileRateLimiter $rateLimiter,
        private SessionManager $session,
        private CsrfTokenManager $csrf,
    ) {}

    public function handle(LoginInput $input, string $clientIp): LoginResult
    {
        $identifier = trim($input->identifier);
        $normalizedKey = $clientIp . '|' . mb_strtolower($identifier, 'UTF-8');

        if ($this->rateLimiter->tooManyAttempts(
            'login_ip',
            $clientIp,
            $this->config->rateLimitLoginIpMaxAttempts,
            $this->config->rateLimitLoginWindowSeconds
        )) {
            return new LoginResult(false, true, 'Zbyt wiele prób logowania z tego adresu IP.');
        }

        if ($this->rateLimiter->tooManyAttempts(
            'login_account',
            $normalizedKey,
            $this->config->rateLimitLoginMaxAttempts,
            $this->config->rateLimitLoginWindowSeconds
        )) {
            return new LoginResult(false, true, 'Zbyt wiele nieudanych prób logowania.');
        }

        if ($identifier === '' || $input->password === '') {
            $this->recordFailure($clientIp, $normalizedKey);
            return new LoginResult(false, false, 'Podaj login lub adres e-mail oraz hasło.');
        }

        $userRow = $this->repository->findByIdentifier($identifier);
        if ($userRow === null || ((int) $userRow['is_active']) !== 1) {
            $this->passwordHasher->verifyDummy($input->password);
            $this->recordFailure($clientIp, $normalizedKey);
            return new LoginResult(false, false, 'Nieprawidłowy login, adres e-mail lub hasło.');
        }

        $hash = (string) $userRow['password_hash'];
        if (!$this->passwordHasher->verify($input->password, $hash)) {
            $this->recordFailure($clientIp, $normalizedKey);
            return new LoginResult(false, false, 'Nieprawidłowy login, adres e-mail lub hasło.');
        }

        $userId = (int) $userRow['id'];
        if ($this->passwordHasher->needsRehash($hash)) {
            $this->repository->updatePasswordHash($userId, $this->passwordHasher->hash($input->password));
        }

        $this->rateLimiter->clear('login_account', $normalizedKey);
        $this->session->login($userId, (int) $userRow['session_version']);
        $this->csrf->rotate();

        return new LoginResult(
            success: true,
            mustChangePassword: ((int) $userRow['must_change_password']) === 1,
        );
    }

    private function recordFailure(string $clientIp, string $normalizedKey): void
    {
        $this->rateLimiter->hit(
            'login_ip',
            $clientIp,
            $this->config->rateLimitLoginIpMaxAttempts,
            $this->config->rateLimitLoginWindowSeconds
        );
        $this->rateLimiter->hit(
            'login_account',
            $normalizedKey,
            $this->config->rateLimitLoginMaxAttempts,
            $this->config->rateLimitLoginWindowSeconds
        );
    }
}