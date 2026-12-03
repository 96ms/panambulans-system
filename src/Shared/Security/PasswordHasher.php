<?php

declare(strict_types=1);

namespace App\Shared\Security;

use App\Shared\Config\AppConfig;
use App\Shared\Config\PasswordHashAlgorithm;
use RuntimeException;

final readonly class PasswordHasher {

    // why php doesnt have lombok :/
    public function __construct(private AppConfig $config) {

    }

    public function hash(string $plainPassword): string {
        $hash = password_hash($plainPassword, $this->algorithmConstant(), $this->algorithmOptions());
        if (!is_string($hash) || $hash === '') {
            throw new RuntimeException('Password hashing failed.');
        }

        return $hash;
    }

    public function verify(string $plainPassword, string $hash): bool {
        return password_verify($plainPassword, $hash);
    }

    public function needsRehash(string $hash): bool {
        return password_needs_rehash($hash, $this->algorithmConstant(), $this->algorithmOptions());
    }

    private function algorithmConstant(): string {
        return match ($this->config->passwordAlgo) {
            PasswordHashAlgorithm::Argon2id => PASSWORD_ARGON2ID,
            PasswordHashAlgorithm::Bcrypt => PASSWORD_BCRYPT,
        };
    }

    private function algorithmOptions(): array {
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