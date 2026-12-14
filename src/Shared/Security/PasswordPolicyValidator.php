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
        foreach ($forbiddenFragments as $fragment) {
            $clean = mb_strtolower(trim(Cast::string($fragment)), 'UTF-8');
            if (mb_strlen($clean, 'UTF-8') >= $this->config->passwordFragmentMinLength && str_contains($lowerPassword, $clean)) {
                $errors[] = 'Hasło nie może zawierać Twojego loginu, adresu e-mail ani imienia/nazwiska.';
                break;
            }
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
