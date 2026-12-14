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
use App\Shared\Value\Cast;
use FastRoute\RouteCollector;

final class CleaningRoutes
{
    public static function register(RouteCollector $r, AppContext $ctx): void
    {
        $adminAndCleaner = [UserRole::Admin, UserRole::Cleaner];

        $ctrl = static fn(): CleaningLogController => new CleaningLogController(
            new CleaningLogRepository($ctx->db->pdo()),
            new AmbulanceRepository($ctx->db->pdo()),
            new CleaningLogHandler($ctx->db->pdo(), $ctx->config, new DurationCalculator($ctx->config->cleaningMaxDurationMinutes)),
            $ctx->config,
            $ctx->renderer,
            $ctx->errorRenderer,
            $ctx->session,
            $ctx->url,
        );

        $r->addRoute('GET', '/cleaning', RouteDefinition::authenticated($adminAndCleaner, static fn(Request $req, AuthenticatedUser $u): Response => $ctrl()->index($req, $u)));
        $r->addRoute('GET', '/cleaning/create', RouteDefinition::authenticated($adminAndCleaner, static fn(Request $req, AuthenticatedUser $u): Response => $ctrl()->showCreateForm($req, $u)));
        $r->addRoute('POST', '/cleaning/create', RouteDefinition::authenticated($adminAndCleaner, static fn(Request $req, AuthenticatedUser $u): Response => $ctrl()->create($req, $u)));
        $r->addRoute('GET', '/cleaning/{id:\d+}/edit', RouteDefinition::authenticated($adminAndCleaner, static fn(Request $req, AuthenticatedUser $u, array $v): Response => $ctrl()->showEditForm($req, $u, Cast::int($v['id'] ?? 0))));
        $r->addRoute('POST', '/cleaning/{id:\d+}/edit', RouteDefinition::authenticated($adminAndCleaner, static fn(Request $req, AuthenticatedUser $u, array $v): Response => $ctrl()->update($req, $u, Cast::int($v['id'] ?? 0))));
        $r->addRoute('GET', '/cleaning/{id:\d+}/audit', RouteDefinition::authenticated($adminAndCleaner, static fn(Request $req, AuthenticatedUser $u, array $v): Response => $ctrl()->audit($req, $u, Cast::int($v['id'] ?? 0))));
    }
}
