<?php

declare(strict_types=1);

namespace App\Shared\Auth;

final readonly class AuthResolution
{
    public function __construct(
        public ?AuthenticatedUser $user,
        public bool $sessionExpired,
    ) {}
}
