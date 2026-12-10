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
use FastRoute\RouteCollector;

final class IssueRoutes {
    public static function register(RouteCollector $r, AppContext $ctx): void {
        $allRoles = [UserRole::Admin, UserRole::Storekeeper, UserRole::Cleaner];

        $ctrl = static fn (): IssueController => new IssueController(
            new IssueRepository($ctx->pdo),
            new AmbulanceRepository($ctx->pdo),
            new ProductRepository($ctx->pdo),
            new CreateIssueHandler($ctx->pdo),
            new UpdateIssueHandler($ctx->pdo, $ctx->config),
            new CancelIssueHandler($ctx->pdo, $ctx->config),
            $ctx->config,
            $ctx->renderer,
            $ctx->errorRenderer,
            $ctx->session,
            $ctx->url,
        );

        $r->addRoute('GET', '/issues', new RouteDefinition(true, $allRoles, fn (Request $req, ?AuthenticatedUser $u): Response => $ctrl()->index($req, $u)));
        $r->addRoute('POST', '/issues', new RouteDefinition(true, $allRoles, fn (Request $req, ?AuthenticatedUser $u): Response => $ctrl()->create($req, $u)));
        $r->addRoute('GET', '/issues/{id:\d+}/edit', new RouteDefinition(true, $allRoles, fn (Request $req, ?AuthenticatedUser $u, array $v): Response => $ctrl()->showEditForm($req, $u, (int) $v['id'])));
        $r->addRoute('POST', '/issues/{id:\d+}/edit', new RouteDefinition(true, $allRoles, fn (Request $req, ?AuthenticatedUser $u, array $v): Response => $ctrl()->update($req, $u, (int) $v['id'])));
        $r->addRoute('POST', '/issues/{id:\d+}/cancel', new RouteDefinition(true, $allRoles, fn (Request $req, ?AuthenticatedUser $u, array $v): Response => $ctrl()->cancel($req, $u, (int) $v['id'])));
        $r->addRoute('GET', '/issues/{id:\d+}/audit', new RouteDefinition(true, $allRoles, fn (Request $req, ?AuthenticatedUser $u, array $v): Response => $ctrl()->audit($req, $u, (int) $v['id'])));
    }
}