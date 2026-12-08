<?php

declare(strict_types=1);

namespace App\Features\Auth\ChangePassword;

final readonly class ChangePasswordInput {
    public function __construct(
        public string $currentPassword,
        public string $newPassword,
        public string $confirmPassword,
    ) {
        
    }
}