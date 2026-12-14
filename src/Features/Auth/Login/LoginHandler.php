<?php

declare(strict_types=1);

namespace App\Features\Auth\Login;

use App\Shared\Auth\SessionManager;
use App\Shared\Config\AppConfig;
use App\Shared\Security\CsrfTokenManager;
use App\Shared\Security\FileRateLimiter;
use App\Shared\Security\PasswordHasher;
use App\Shared\Value\Cast;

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
        if ($userRow === null || Cast::int($userRow['is_active'] ?? 0) !== 1) {
            $this->recordFailure($clientIp, $normalizedKey);
            if ($this->passwordHasher->verifyDummy($input->password)) {
                return new LoginResult(false, false, 'Nieprawidłowy login, adres e-mail lub hasło.');
            }

            return new LoginResult(false, false, 'Nieprawidłowy login, adres e-mail lub hasło.');
        }

        $hash = Cast::string($userRow['password_hash'] ?? '');
        if (!$this->passwordHasher->verify($input->password, $hash)) {
            $this->recordFailure($clientIp, $normalizedKey);
            return new LoginResult(false, false, 'Nieprawidłowy login, adres e-mail lub hasło.');
        }

        $userId = Cast::int($userRow['id'] ?? 0);
        if ($this->passwordHasher->needsRehash($hash)) {
            $this->repository->updatePasswordHash($userId, $this->passwordHasher->hash($input->password));
        }

        $this->rateLimiter->clear('login_account', $normalizedKey);
        $this->session->login($userId, Cast::int($userRow['session_version'] ?? 1, 1));
        $this->csrf->rotate();

        return new LoginResult(
            success: true,
            mustChangePassword: Cast::int($userRow['must_change_password'] ?? 0) === 1,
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
