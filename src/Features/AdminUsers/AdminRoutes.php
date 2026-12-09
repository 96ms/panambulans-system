<?php

declare(strict_types=1);

namespace App\Features\AdminUsers;

use App\App\AppContext;
use App\App\RouteDefinition;
use App\Features\AdminAmbulances\AmbulanceController;
use App\Features\AdminAmbulances\AmbulanceRepository;
use App\Features\AdminDictionaries\DictionaryController;
use App\Features\AdminDictionaries\DictionaryRepository;
use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\UserRole;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use FastRoute\RouteCollector;
// https://github.com/nikic/FastRoute
final class AdminRoutes {
    public static function register(RouteCollector $r, AppContext $ctx): void {
        $adminOnly = [UserRole::Admin];

        $userCtrl = static function () use ($ctx): AdminUserController {
            $repo = new AdminUserRepository($ctx->pdo);
            $handler = new AdminUserHandler($ctx->config, $repo, $ctx->passwordHasher, $ctx->passwordPolicy);
            return new AdminUserController($repo, $handler, $ctx->renderer, $ctx->session, $ctx->url);
        };

        $ambCtrl = static fn (): AmbulanceController => new AmbulanceController(
            new AmbulanceRepository($ctx->pdo),
            $ctx->renderer,
            $ctx->session,
            $ctx->url,
        );

        $dictCtrl = static fn (): DictionaryController => new DictionaryController(
            new DictionaryRepository($ctx->pdo),
            $ctx->renderer,
            $ctx->session,
            $ctx->url,
        );

        $r->addRoute('GET', '/admin/users', new RouteDefinition(true, $adminOnly, fn (Request $req, ?AuthenticatedUser $u): Response => $userCtrl()->index($req, $u)));
        $r->addRoute('POST', '/admin/users', new RouteDefinition(true, $adminOnly, fn (Request $req, ?AuthenticatedUser $u): Response => $userCtrl()->create($req, $u)));
        $r->addRoute('POST', '/admin/users/{id:\d+}/update', new RouteDefinition(true, $adminOnly, fn (Request $req, ?AuthenticatedUser $u, array $v): Response => $userCtrl()->update($req, $u, (int) $v['id'])));
        $r->addRoute('POST', '/admin/users/{id:\d+}/reset-password', new RouteDefinition(true, $adminOnly, fn (Request $req, ?AuthenticatedUser $u, array $v): Response => $userCtrl()->resetPassword($req, $u, (int) $v['id'])));

        $r->addRoute('GET', '/admin/ambulances', new RouteDefinition(true, $adminOnly, fn (Request $req, ?AuthenticatedUser $u): Response => $ambCtrl()->index($req, $u)));
        $r->addRoute('POST', '/admin/ambulances', new RouteDefinition(true, $adminOnly, fn (Request $req, ?AuthenticatedUser $u): Response => $ambCtrl()->create($req, $u)));
        $r->addRoute('POST', '/admin/ambulances/{id:\d+}/update', new RouteDefinition(true, $adminOnly, fn (Request $req, ?AuthenticatedUser $u, array $v): Response => $ambCtrl()->update($req, $u, (int) $v['id'])));

        $r->addRoute('GET', '/admin/dictionaries', new RouteDefinition(true, $adminOnly, fn (Request $req, ?AuthenticatedUser $u): Response => $dictCtrl()->index($req, $u)));
        $r->addRoute('POST', '/admin/dictionaries/categories', new RouteDefinition(true, $adminOnly, fn (Request $req, ?AuthenticatedUser $u): Response => $dictCtrl()->createCategory($req, $u)));
        $r->addRoute('POST', '/admin/dictionaries/categories/{id:\d+}/update', new RouteDefinition(true, $adminOnly, fn (Request $req, ?AuthenticatedUser $u, array $v): Response => $dictCtrl()->updateCategory($req, $u, (int) $v['id'])));
        $r->addRoute('POST', '/admin/dictionaries/units', new RouteDefinition(true, $adminOnly, fn (Request $req, ?AuthenticatedUser $u): Response => $dictCtrl()->createUnit($req, $u)));
        $r->addRoute('POST', '/admin/dictionaries/units/{id:\d+}/update', new RouteDefinition(true, $adminOnly, fn (Request $req, ?AuthenticatedUser $u, array $v): Response => $dictCtrl()->updateUnit($req, $u, (int) $v['id'])));
        $r->addRoute('POST', '/admin/dictionaries/sections', new RouteDefinition(true, $adminOnly, fn (Request $req, ?AuthenticatedUser $u): Response => $dictCtrl()->createSection($req, $u)));
        $r->addRoute('POST', '/admin/dictionaries/sections/{id:\d+}/update', new RouteDefinition(true, $adminOnly, fn (Request $req, ?AuthenticatedUser $u, array $v): Response => $dictCtrl()->updateSection($req, $u, (int) $v['id'])));
        $r->addRoute('POST', '/admin/dictionaries/tasks', new RouteDefinition(true, $adminOnly, fn (Request $req, ?AuthenticatedUser $u): Response => $dictCtrl()->createTask($req, $u)));
        $r->addRoute('POST', '/admin/dictionaries/tasks/{id:\d+}/update', new RouteDefinition(true, $adminOnly, fn (Request $req, ?AuthenticatedUser $u, array $v): Response => $dictCtrl()->updateTask($req, $u, (int) $v['id'])));
    }
}