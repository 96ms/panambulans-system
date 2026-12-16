<?php

declare(strict_types=1);

namespace App\Shared\Security;

use App\Shared\Config\AppConfig;
use App\Shared\Config\PasswordHashAlgorithm;
use App\Shared\Config\PwnedCheckMode;
use App\Shared\Value\Cast;

final readonly class PasswordPolicyValidator
{
    public function __construct(
        private AppConfig $config,
        private HibpClient $hibpClient,
    ) {}

    public function validate(string $password, array $forbiddenFragments = []): array
    {
        $errors = [];
        $length = mb_strlen($password, 'UTF-8');

        if ($length < $this->config->passwordMinLength) {
            $errors[] = sprintf('Hasło musi mieć co najmniej %d znaków.', $this->config->passwordMinLength);
        }

        $maxBytes = $this->config->passwordAlgo === PasswordHashAlgorithm::Bcrypt
            ? $this->config->passwordMaxBytesBcrypt
            : $this->config->passwordMaxBytesArgon2;
        if (strlen($password) > $maxBytes) {
            $errors[] = sprintf('Hasło nie może przekraczać %d bajtów dla wybranego algorytmu.', $maxBytes);
        }

        if (trim($password) === '') {
            $errors[] = 'Hasło nie może składać się wyłącznie z białych znaków.';
        }

        $lowerPassword = mb_strtolower($password, 'UTF-8');
        if ($this->containsForbiddenFragment($lowerPassword, $forbiddenFragments)) {
            $errors[] = 'Hasło nie może zawierać Twojego loginu, adresu e-mail ani imienia/nazwiska.';
        }

        if ($this->isWeakLocal($lowerPassword)) {
            $errors[] = 'Wybrane hasło jest zbyt słabe lub znajduje się na liście popularnych haseł.';
        } elseif ($this->config->passwordPwnedMode === PwnedCheckMode::Hibp) {
            $compromised = $this->hibpClient->isCompromised($password);
            if ($compromised === true) {
                $errors[] = 'To hasło pojawiło się w znanych wyciekach danych. Wybierz inne hasło lub frazę.';
            }
        }

        return $errors;
    }

    private function containsForbiddenFragment(string $lowerPassword, array $forbiddenFragments): bool
    {
        $minLen = $this->config->passwordFragmentMinLength;
        $tokenMinLen = max(4, $minLen);

        foreach ($forbiddenFragments as $fragment) {
            $clean = mb_strtolower(trim(Cast::string($fragment)), 'UTF-8');
            if ($clean === '') {
                continue;
            }

            if (mb_strlen($clean, 'UTF-8') >= $minLen && str_contains($lowerPassword, $clean)) {
                return true;
            }

            $localPart = str_contains($clean, '@') ? (strstr($clean, '@', true) ?: $clean) : $clean;
            $parts = preg_split('/[\s._-]+/u', $localPart);
            if (!is_array($parts)) {
                continue;
            }

            foreach ($parts as $part) {
                if (mb_strlen($part, 'UTF-8') >= $tokenMinLen && str_contains($lowerPassword, $part)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function isWeakLocal(string $normalized): bool
    {
        $trimmed = trim($normalized);
        if ($trimmed === '') {
            return false;
        }

        foreach ($this->config->weakPasswords as $weak) {
            $normalizedWeak = mb_strtolower(trim(Cast::string($weak)), 'UTF-8');
            if ($normalizedWeak !== '' && $trimmed === $normalizedWeak) {
                return true;
            }
        }

        if (preg_match('/^(.)\1+$/u', $trimmed) === 1) {
            return true;
        }

        if (mb_strlen($trimmed, 'UTF-8') < 4) {
            return false;
        }

        return str_contains('01234567890123456789', $trimmed)
            || str_contains('98765432109876543210', $trimmed)
            || str_contains('abcdefghijklmnopqrstuvwxyz', $trimmed)
            || str_contains('zyxwvutsrqponmlkjihgfedcba', $trimmed)
            || str_contains('qwertyuiopasdfghjklzxcvbnm', $trimmed);
    }
}
