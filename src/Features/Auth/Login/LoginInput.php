<?php

declare(strict_types=1);

namespace App\Features\Auth\Login;

final readonly class LoginInput {
    public function __construct(
        public string $identifier,
        public string $password,
    ) {
        
    }
}