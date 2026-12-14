<?php

declare(strict_types=1);

namespace App\Features\StockIssues;

use App\App\AppContext;
use App\App\RouteDefinition;
use App\Features\AdminAmbulances\AmbulanceRepository;
use App\Features\Products\ProductRepository;
use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\UserRole;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Value\Cast;
use FastRoute\RouteCollector;

final class IssueRoutes
{
    public static function register(RouteCollector $r, AppContext $ctx): void
    {
        $allRoles = [UserRole::Admin, UserRole::Storekeeper, UserRole::Cleaner];

        $ctrl = static fn(): IssueController => new IssueController(
            new IssueRepository($ctx->db->pdo()),
            new AmbulanceRepository($ctx->db->pdo()),
            new ProductRepository($ctx->db->pdo()),
            new CreateIssueHandler($ctx->db->pdo()),
            new UpdateIssueHandler($ctx->db->pdo(), $ctx->config),
            new CancelIssueHandler($ctx->db->pdo(), $ctx->config),
            $ctx->config,
            $ctx->renderer,
            $ctx->errorRenderer,
            $ctx->session,
            $ctx->url,
        );

        $r->addRoute('GET', '/issues', RouteDefinition::authenticated($allRoles, static fn(Request $req, AuthenticatedUser $u): Response => $ctrl()->index($req, $u)));
        $r->addRoute('POST', '/issues', RouteDefinition::authenticated($allRoles, static fn(Request $req, AuthenticatedUser $u): Response => $ctrl()->create($req, $u)));
        $r->addRoute('GET', '/issues/{id:\d+}/edit', RouteDefinition::authenticated($allRoles, static fn(Request $req, AuthenticatedUser $u, array $v): Response => $ctrl()->showEditForm($req, $u, Cast::int($v['id'] ?? 0))));
        $r->addRoute('POST', '/issues/{id:\d+}/edit', RouteDefinition::authenticated($allRoles, static fn(Request $req, AuthenticatedUser $u, array $v): Response => $ctrl()->update($req, $u, Cast::int($v['id'] ?? 0))));
        $r->addRoute('POST', '/issues/{id:\d+}/cancel', RouteDefinition::authenticated($allRoles, static fn(Request $req, AuthenticatedUser $u, array $v): Response => $ctrl()->cancel($req, $u, Cast::int($v['id'] ?? 0))));
        $r->addRoute('GET', '/issues/{id:\d+}/audit', RouteDefinition::authenticated($allRoles, static fn(Request $req, AuthenticatedUser $u, array $v): Response => $ctrl()->audit($req, $u, Cast::int($v['id'] ?? 0))));
    }
}
