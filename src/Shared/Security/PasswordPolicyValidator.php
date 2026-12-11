<?php

declare(strict_types=1);

namespace App\Shared\Security;

use App\Shared\Config\AppConfig;
use App\Shared\Config\PasswordHashAlgorithm;
use App\Shared\Config\PwnedCheckMode;

final readonly class PasswordPolicyValidator
{
    public function __construct(
        private AppConfig $config,
        private HibpClient $hibpClient,
    ) {}

    // char count, maks bytes, without name/surname etc, hibp, local check, symbol, number
    public function validate(string $password, array $forbiddenFragments = []): array
    {
        $errors = [];
        $length = mb_strlen($password, 'UTF-8');

        if ($length < $this->config->passwordMinLength) {
            $errors[] = sprintf('Haslo musi miec co najmniej %d znakow', $this->config->passwordMinLength);
        }

        $maxLength = $this->config->passwordAlgo === PasswordHashAlgorithm::Bcrypt
            ? $this->config->passwordMaxBytesBcrypt
            : $this->config->passwordMaxBytesArgon2;
        if (strlen($password) > $maxLength) {
            $errors[] = sprintf('Haslo nie moze przekraczac %d dla wybranego algorytmu', $maxLength);
        }

        if (trim($password) === '') {
            $errors[] = 'Haslo nie moze skladac sie wylacznie z bialych znakow';
        }

        $lowerPassword = mb_strtolower($password, 'UTF-8');
        foreach ($forbiddenFragments as $fragment) {
            $clean = mb_strtolower(trim((string) $fragment), 'UTF-8');
            if (mb_strlen($clean, 'UTF-8') >= $this->config->passwordFragmentMinLength && str_contains($lowerPassword, $clean)) {
                $errors[] = 'Haslo nie moze zawierac Twojego loginu, adresu e-mail ani imienia/nazwiska';
                break;
            }
        }

        if ($this->isWeakLocal($lowerPassword)) {
            $errors[] = 'Wybrane haslo jest zbyt banalne lub znajduje sie na liscie popularnych hasel';
        } elseif ($this->config->passwordPwnedMode === PwnedCheckMode::Hibp) {
            $compromised = $this->hibpClient->isCompromised($password);
            if ($compromised === true) {
                $errors[] = 'To haslo pojawilo się w znanych wyciekach danych. Wybierz inne haslo lub fraze';
            }
        }

        return $errors;
    }

    private function isWeakLocal(string $normalized): bool
    {
        if (in_array(trim($normalized), $this->config->weakPasswords, true)) {
            return true;
        }

        if (preg_match('/^(.)\1+$/u', trim($normalized)) === 1) {
            return true;
        }

        return str_contains('01234567890123456789', $normalized)
            || str_contains('abcdefghijklmnopqrstuvwxyz', $normalized);
    }
}
