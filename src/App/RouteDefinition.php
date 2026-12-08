<?php

declare(strict_types=1);

namespace App\App;

use Closure;

final readonly class RouteDefinition {
    public function __construct(
        public bool $requiresAuth,
        public array $allowedRoles,
        public Closure $handler,
    ) {
    }
}