<?php

declare(strict_types=1);

namespace App\Features\AdminUsers;

use App\App\AppContext;
use App\App\RouteDefinition;
use App\Features\AdminAmbulances\AmbulanceController;
use App\Features\AdminAmbulances\AmbulanceHandler;
use App\Features\AdminAmbulances\AmbulanceRepository;
use App\Features\AdminDictionaries\DictionaryController;
use App\Features\AdminDictionaries\DictionaryHandler;
use App\Features\AdminDictionaries\DictionaryRepository;
use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\UserRole;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Value\Cast;
use FastRoute\RouteCollector;

final class AdminRoutes
{
    public static function register(RouteCollector $r, AppContext $ctx): void
    {
        $adminOnly = [UserRole::Admin];

        $userCtrl = static function () use ($ctx): AdminUserController {
            $repo = new AdminUserRepository($ctx->db->pdo());
            $handler = new AdminUserHandler($ctx->config, $repo, $ctx->passwordHasher, $ctx->passwordPolicy);
            return new AdminUserController($repo, $handler, $ctx->renderer, $ctx->session, $ctx->url);
        };

        $ambCtrl = static function () use ($ctx): AmbulanceController {
            $repo = new AmbulanceRepository($ctx->db->pdo());
            return new AmbulanceController($repo, new AmbulanceHandler($repo), $ctx->renderer, $ctx->session, $ctx->url);
        };

        $dictCtrl = static function () use ($ctx): DictionaryController {
            $repo = new DictionaryRepository($ctx->db->pdo());
            return new DictionaryController($repo, new DictionaryHandler($repo), $ctx->renderer, $ctx->session, $ctx->url);
        };

        $r->addRoute('GET', '/admin/users', RouteDefinition::authenticated($adminOnly, static fn(Request $req, AuthenticatedUser $u): Response => $userCtrl()->index($req, $u)));
        $r->addRoute('POST', '/admin/users', RouteDefinition::authenticated($adminOnly, static fn(Request $req, AuthenticatedUser $u): Response => $userCtrl()->create($req, $u)));
        $r->addRoute('POST', '/admin/users/{id:\d+}/update', RouteDefinition::authenticated($adminOnly, static fn(Request $req, AuthenticatedUser $u, array $v): Response => $userCtrl()->update($req, $u, Cast::int($v['id'] ?? 0))));
        $r->addRoute('POST', '/admin/users/{id:\d+}/reset-password', RouteDefinition::authenticated($adminOnly, static fn(Request $req, AuthenticatedUser $u, array $v): Response => $userCtrl()->resetPassword($req, $u, Cast::int($v['id'] ?? 0))));

        $r->addRoute('GET', '/admin/ambulances', RouteDefinition::authenticated($adminOnly, static fn(Request $req, AuthenticatedUser $u): Response => $ambCtrl()->index($req, $u)));
        $r->addRoute('POST', '/admin/ambulances', RouteDefinition::authenticated($adminOnly, static fn(Request $req, AuthenticatedUser $u): Response => $ambCtrl()->create($req, $u)));
        $r->addRoute('POST', '/admin/ambulances/{id:\d+}/update', RouteDefinition::authenticated($adminOnly, static fn(Request $req, AuthenticatedUser $u, array $v): Response => $ambCtrl()->update($req, $u, Cast::int($v['id'] ?? 0))));

        $r->addRoute('GET', '/admin/dictionaries', RouteDefinition::authenticated($adminOnly, static fn(Request $req, AuthenticatedUser $u): Response => $dictCtrl()->index($req, $u)));
        $r->addRoute('POST', '/admin/dictionaries/categories', RouteDefinition::authenticated($adminOnly, static fn(Request $req, AuthenticatedUser $u): Response => $dictCtrl()->createCategory($req)));
        $r->addRoute('POST', '/admin/dictionaries/categories/{id:\d+}/update', RouteDefinition::authenticated($adminOnly, static fn(Request $req, AuthenticatedUser $u, array $v): Response => $dictCtrl()->updateCategory($req, Cast::int($v['id'] ?? 0))));
        $r->addRoute('POST', '/admin/dictionaries/units', RouteDefinition::authenticated($adminOnly, static fn(Request $req, AuthenticatedUser $u): Response => $dictCtrl()->createUnit($req)));
        $r->addRoute('POST', '/admin/dictionaries/units/{id:\d+}/update', RouteDefinition::authenticated($adminOnly, static fn(Request $req, AuthenticatedUser $u, array $v): Response => $dictCtrl()->updateUnit($req, Cast::int($v['id'] ?? 0))));
        $r->addRoute('POST', '/admin/dictionaries/sections', RouteDefinition::authenticated($adminOnly, static fn(Request $req, AuthenticatedUser $u): Response => $dictCtrl()->createSection($req)));
        $r->addRoute('POST', '/admin/dictionaries/sections/{id:\d+}/update', RouteDefinition::authenticated($adminOnly, static fn(Request $req, AuthenticatedUser $u, array $v): Response => $dictCtrl()->updateSection($req, Cast::int($v['id'] ?? 0))));
        $r->addRoute('POST', '/admin/dictionaries/tasks', RouteDefinition::authenticated($adminOnly, static fn(Request $req, AuthenticatedUser $u): Response => $dictCtrl()->createTask($req)));
        $r->addRoute('POST', '/admin/dictionaries/tasks/{id:\d+}/update', RouteDefinition::authenticated($adminOnly, static fn(Request $req, AuthenticatedUser $u, array $v): Response => $dictCtrl()->updateTask($req, Cast::int($v['id'] ?? 0))));
    }
}
