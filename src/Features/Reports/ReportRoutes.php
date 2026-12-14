<?php

declare(strict_types=1);

namespace App\Features\Reports;

use App\App\AppContext;
use App\App\RouteDefinition;
use App\Features\AdminAmbulances\AmbulanceRepository;
use App\Features\AdminUsers\AdminUserRepository;
use App\Features\Products\ProductRepository;
use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\UserRole;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use FastRoute\RouteCollector;

final class ReportRoutes
{
    public static function register(RouteCollector $r, AppContext $ctx): void
    {
        $adminAndStore = [UserRole::Admin, UserRole::Storekeeper];
        $adminOnly = [UserRole::Admin];

        $ctrl = static fn(): ReportController => new ReportController(
            $ctx->config,
            new ReportRepository($ctx->db->pdo()),
            new AmbulanceRepository($ctx->db->pdo()),
            new ProductRepository($ctx->db->pdo()),
            new AdminUserRepository($ctx->db->pdo()),
            new CsvExporter($ctx->config),
            new PdfExporter($ctx->config, $ctx->renderer),
            $ctx->renderer,
            $ctx->errorRenderer,
        );

        $r->addRoute('GET', '/reports', RouteDefinition::authenticated($adminAndStore, static fn(Request $req, AuthenticatedUser $u): Response => $ctrl()->index($req, $u)));
        $r->addRoute('GET', '/reports/monthly', RouteDefinition::authenticated($adminAndStore, static fn(Request $req, AuthenticatedUser $u): Response => $ctrl()->monthly($req, $u)));
        $r->addRoute('GET', '/reports/ambulances', RouteDefinition::authenticated($adminAndStore, static fn(Request $req, AuthenticatedUser $u): Response => $ctrl()->ambulances($req, $u)));
        $r->addRoute('GET', '/reports/issues', RouteDefinition::authenticated($adminAndStore, static fn(Request $req, AuthenticatedUser $u): Response => $ctrl()->issues($req, $u)));
        $r->addRoute('GET', '/reports/cleaning', RouteDefinition::authenticated($adminOnly, static fn(Request $req, AuthenticatedUser $u): Response => $ctrl()->cleaning($req, $u)));
    }
}
