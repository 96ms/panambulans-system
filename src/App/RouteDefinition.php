<?php

declare(strict_types=1);

namespace App\App;

use Closure;

final readonly class RouteDefinition
{
    private function __construct(
        public bool $requiresAuth,
        public array $allowedRoles,
        public Closure $handler,
    ) {}

    public static function public(Closure $handler): self
    {
        return new self(false, [], $handler);
    }

    public static function authenticated(array $allowedRoles, Closure $handler): self
    {
        return new self(true, $allowedRoles, $handler);
    }
}
