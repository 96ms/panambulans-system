<?php

declare(strict_types=1);

namespace App\Features\Auth\Login;

final readonly class LoginResult {
    public function __construct(
        public bool $success,
        public bool $rateLimited = false,
        public ?string $errorMessage = null,
        public bool $mustChangePassword = false,
        
    ){

    }
}