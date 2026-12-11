<?php

declare(strict_types=1);

namespace App\Shared\Security;

use App\Shared\Auth\SessionManager;

final readonly class CsrfTokenManager
{
    private const string SESSION_KEY = '_csrf_token';

    public function __construct(private SessionManager $session) {}

    public function token(): string
    {
        $existing = $this->session->getString(self::SESSION_KEY);
        if ($existing !== '') {
            return $existing;
        }

        $generated = bin2hex(random_bytes(32));
        $this->session->set(self::SESSION_KEY, $generated);
        return $generated;
    }

    public function verify(string $submittedToken): bool
    {
        $stored = $this->session->getString(self::SESSION_KEY);
        if ($stored === '' || $submittedToken === '') {
            return false;
        }

        return hash_equals($stored, $submittedToken);
    }

    public function rotate(): string
    {
        $generated = bin2hex(random_bytes(32));
        $this->session->set(self::SESSION_KEY, $generated);
        return $generated;
    }
}
