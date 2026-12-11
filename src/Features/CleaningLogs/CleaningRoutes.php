<?php

declare(strict_types=1);

namespace App\Features\CleaningLogs;

use App\App\AppContext;
use App\App\RouteDefinition;
use App\Features\AdminAmbulances\AmbulanceRepository;
use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\UserRole;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use FastRoute\RouteCollector;

final class CleaningRoutes {
    public static function register(RouteCollector $r, AppContext $ctx): void {
        $adminAndCleaner = [UserRole::Admin, UserRole::Cleaner];

        $ctrl = static fn (): CleaningLogController => new CleaningLogController(
            new CleaningLogRepository($ctx->pdo),
            new AmbulanceRepository($ctx->pdo),
            new CleaningLogHandler($ctx->pdo, $ctx->config, new DurationCalculator($ctx->config->cleaningMaxDurationMinutes)),
            $ctx->config,
            $ctx->renderer,
            $ctx->errorRenderer,
            $ctx->session,
            $ctx->url,
        );

        $r->addRoute('GET', '/cleaning', new RouteDefinition(true, $adminAndCleaner, fn (Request $req, ?AuthenticatedUser $u): Response => $ctrl()->index($req, $u)));
        $r->addRoute('GET', '/cleaning/create', new RouteDefinition(true, $adminAndCleaner, fn (Request $req, ?AuthenticatedUser $u): Response => $ctrl()->showCreateForm($req, $u)));
        $r->addRoute('POST', '/cleaning/create', new RouteDefinition(true, $adminAndCleaner, fn (Request $req, ?AuthenticatedUser $u): Response => $ctrl()->create($req, $u)));
        $r->addRoute('GET', '/cleaning/{id:\d+}/edit', new RouteDefinition(true, $adminAndCleaner, fn (Request $req, ?AuthenticatedUser $u, array $v): Response => $ctrl()->showEditForm($req, $u, (int) $v['id'])));
        $r->addRoute('POST', '/cleaning/{id:\d+}/edit', new RouteDefinition(true, $adminAndCleaner, fn (Request $req, ?AuthenticatedUser $u, array $v): Response => $ctrl()->update($req, $u, (int) $v['id'])));
        $r->addRoute('GET', '/cleaning/{id:\d+}/audit', new RouteDefinition(true, $adminAndCleaner, fn (Request $req, ?AuthenticatedUser $u, array $v): Response => $ctrl()->audit($req, $u, (int) $v['id'])));
    }
}