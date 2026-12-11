<?php

declare(strict_types=1);

namespace App\App;

use App\Features\AdminUsers\AdminRoutes;
use App\Features\Auth\AuthRoutes;
use App\Features\CleaningLogs\CleaningRoutes;
use App\Features\InventoryHistory\InventoryRoutes;
use App\Features\Reports\ReportRoutes;
use App\Features\StockIssues\IssueRoutes;
use FastRoute\Dispatcher;
use FastRoute\RouteCollector;

use function FastRoute\simpleDispatcher;

final class RouterFactory
{
    public static function createDispatcher(AppContext $ctx): Dispatcher
    {
        return simpleDispatcher(static function (RouteCollector $r) use ($ctx): void {
            AuthRoutes::register($r, $ctx);
            AdminRoutes::register($r, $ctx);
            InventoryRoutes::register($r, $ctx);
            IssueRoutes::register($r, $ctx);
            CleaningRoutes::register($r, $ctx);
            ReportRoutes::register($r, $ctx);
        });
    }
}
