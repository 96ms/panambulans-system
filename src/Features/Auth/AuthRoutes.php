<?php

declare(strict_types=1);

namespace App\Features\Auth;

use App\App\AppContext;
use App\App\RouteDefinition;
use App\Features\Auth\ChangePassword\ChangePasswordController;
use App\Features\Auth\ChangePassword\ChangePasswordHandler;
use App\Features\Auth\ChangePassword\ChangePasswordRepository;
use App\Features\Auth\Login\LoginController;
use App\Features\Auth\Login\LoginHandler;
use App\Features\Auth\Login\LoginRepository;
use App\Features\Auth\Logout\LogoutController;
use App\Features\Dashboard\DashboardController;
use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\UserRole;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use FastRoute\RouteCollector;

final class AuthRoutes
{
    public static function register(RouteCollector $r, AppContext $ctx): void
    {
        $allRoles = [UserRole::Admin, UserRole::Storekeeper, UserRole::Cleaner];

        $loginController = static fn(): LoginController => new LoginController(
            $ctx->authGuard,
            new LoginHandler(
                $ctx->config,
                new LoginRepository($ctx->db->pdo()),
                $ctx->passwordHasher,
                $ctx->rateLimiter,
                $ctx->session,
                $ctx->csrf,
            ),
            $ctx->renderer,
            $ctx->errorRenderer,
            $ctx->session,
            $ctx->url,
            $ctx->ipResolver,
        );

        $logoutController = static fn(): LogoutController => new LogoutController($ctx->session, $ctx->url);

        $passwordController = static fn(): ChangePasswordController => new ChangePasswordController(
            new ChangePasswordHandler(
                new ChangePasswordRepository($ctx->db->pdo()),
                $ctx->passwordHasher,
                $ctx->passwordPolicy,
                $ctx->session,
            ),
            $ctx->renderer,
            $ctx->session,
            $ctx->url,
        );

        $dashboardController = static fn(): DashboardController => new DashboardController($ctx->renderer, $ctx->session);

        $r->addRoute('GET', '/login', RouteDefinition::public(static fn(Request $req): Response => $loginController()->showForm()));
        $r->addRoute('POST', '/login', RouteDefinition::public(static fn(Request $req): Response => $loginController()->submit($req)));
        $r->addRoute('POST', '/logout', RouteDefinition::authenticated($allRoles, static fn(Request $req, AuthenticatedUser $u): Response => $logoutController()->handle()));
        $r->addRoute('GET', '/account/password', RouteDefinition::authenticated($allRoles, static fn(Request $req, AuthenticatedUser $u): Response => $passwordController()->showForm($req, $u)));
        $r->addRoute('POST', '/account/password', RouteDefinition::authenticated($allRoles, static fn(Request $req, AuthenticatedUser $u): Response => $passwordController()->submit($req, $u)));
        $r->addRoute('GET', '/', RouteDefinition::authenticated($allRoles, static fn(Request $req, AuthenticatedUser $u): Response => $dashboardController()->index($req, $u)));
    }
}
