<?php

declare(strict_types=1);

namespace App\App;

use App\Features\AdminUsers\AdminRoutes;
use App\Features\Auth\AuthRoutes;
use App\Features\Products\InventoryRoutes;
use FastRoute\Dispatcher;
use FastRoute\RouteCollector;
use function FastRoute\simpleDispatcher;

final class RouterFactory {
    public static function createDispatcher(AppContext $ctx): Dispatcher {
        return simpleDispatcher(static function (RouteCollector $r) use ($ctx): void {
            AuthRoutes::register($r, $ctx);
            AdminRoutes::register($r, $ctx);
            InventoryRoutes::register($r, $ctx);
        });
    }
}