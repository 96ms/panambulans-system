<?php

declare(strict_types=1);

namespace App\Shared\Security;

use App\Shared\Config\AppConfig;
use App\Shared\Config\PasswordHashAlgorithm;
use RuntimeException;

final readonly class PasswordHasher
{
    private const string DUMMY_ARGON2ID_HASH = '$argon2id$v=19$m=65536,t=4,p=1$c29tZXNhbHQxMjM0NTY3OA$AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA';
    private const string DUMMY_BCRYPT_HASH = '$2y$12$abcdefghijklmnopqrstuuABCDEFGHIJKLMNOPQRSTUVWXYZ01234';

    public function __construct(private AppConfig $config) {}

    public function hash(string $plainPassword): string
    {
        $hash = password_hash($plainPassword, $this->algorithmConstant(), $this->algorithmOptions());
        if ($hash === '') {
            throw new RuntimeException('Password hashing failed.');
        }

        return $hash;
    }

    public function verify(string $plainPassword, string $hash): bool
    {
        return password_verify($plainPassword, $hash);
    }

    public function verifyDummy(string $plainPassword): void
    {
        $dummy = match ($this->config->passwordAlgo) {
            PasswordHashAlgorithm::Argon2id => self::DUMMY_ARGON2ID_HASH,
            PasswordHashAlgorithm::Bcrypt => self::DUMMY_BCRYPT_HASH,
        };

        password_verify($plainPassword, $dummy);
    }

    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, $this->algorithmConstant(), $this->algorithmOptions());
    }

    private function algorithmConstant(): string
    {
        return match ($this->config->passwordAlgo) {
            PasswordHashAlgorithm::Argon2id => PASSWORD_ARGON2ID,
            PasswordHashAlgorithm::Bcrypt => PASSWORD_BCRYPT,
        };
    }

    private function algorithmOptions(): array
    {
        return match ($this->config->passwordAlgo) {
            PasswordHashAlgorithm::Argon2id => [
                'memory_cost' => $this->config->argon2MemoryCost,
                'time_cost' => $this->config->argon2TimeCost,
                'threads' => $this->config->argon2Threads,
            ],
            PasswordHashAlgorithm::Bcrypt => [
                'cost' => $this->config->bcryptCost,
            ],
        };
    }
}