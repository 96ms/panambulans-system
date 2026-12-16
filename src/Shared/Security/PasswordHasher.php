<?php

declare(strict_types=1);

namespace App\Shared\Security;

use App\Shared\Config\AppConfig;
use App\Shared\Config\PasswordHashAlgorithm;

final readonly class PasswordHasher
{
    private const string DUMMY_ARGON2ID_HASH = '$argon2id$v=19$m=65536,t=4,p=1$c29tZXNhbHQxMjM0NTY3OA$AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA';
    private const string DUMMY_BCRYPT_HASH = '$2y$12$abcdefghijklmnopqrstuuABCDEFGHIJKLMNOPQRSTUVWXYZ01234';
    private const int MIN_VERIFY_BYTES_LIMIT = 1024;

    public function __construct(private AppConfig $config) {}

    public function hash(string $plainPassword): string
    {
        return password_hash($plainPassword, $this->algorithmConstant(), $this->algorithmOptions());
    }

    public function verify(string $plainPassword, string $hash): bool
    {
        if (strlen($plainPassword) > $this->maxVerifyBytes()) {
            return false;
        }

        return password_verify($plainPassword, $hash);
    }

    public function verifyDummy(string $plainPassword): bool
    {
        $bounded = substr($plainPassword, 0, $this->maxVerifyBytes());
        $dummy = match ($this->config->passwordAlgo) {
            PasswordHashAlgorithm::Argon2id => self::DUMMY_ARGON2ID_HASH,
            PasswordHashAlgorithm::Bcrypt => self::DUMMY_BCRYPT_HASH,
        };

        return password_verify($bounded, $dummy);
    }

    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, $this->algorithmConstant(), $this->algorithmOptions());
    }

    private function maxVerifyBytes(): int
    {
        return max(self::MIN_VERIFY_BYTES_LIMIT, $this->config->passwordMaxBytesArgon2);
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
