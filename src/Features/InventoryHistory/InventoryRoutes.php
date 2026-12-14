<?php

declare(strict_types=1);

namespace App\Features\InventoryHistory;

use App\App\AppContext;
use App\App\RouteDefinition;
use App\Features\AdminDictionaries\DictionaryRepository;
use App\Features\Products\ProductController;
use App\Features\Products\ProductHandler;
use App\Features\Products\ProductRepository;
use App\Features\StockReceipts\ReceiptController;
use App\Features\StockReceipts\ReceiptHandler;
use App\Features\StockReceipts\ReceiptRepository;
use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\UserRole;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Value\Cast;
use FastRoute\RouteCollector;

final class InventoryRoutes
{
    public static function register(RouteCollector $r, AppContext $ctx): void
    {
        $allRoles = [UserRole::Admin, UserRole::Storekeeper, UserRole::Cleaner];
        $adminAndStore = [UserRole::Admin, UserRole::Storekeeper];

        $productCtrl = static function () use ($ctx): ProductController {
            $repo = new ProductRepository($ctx->db->pdo());
            return new ProductController(
                $repo,
                new DictionaryRepository($ctx->db->pdo()),
                new ProductHandler($repo, $ctx->config),
                $ctx->config,
                $ctx->renderer,
                $ctx->errorRenderer,
                $ctx->session,
                $ctx->url,
            );
        };

        $receiptCtrl = static fn(): ReceiptController => new ReceiptController(
            new ReceiptRepository($ctx->db->pdo()),
            new ProductRepository($ctx->db->pdo()),
            new ReceiptHandler($ctx->db->pdo(), $ctx->config),
            $ctx->config,
            $ctx->renderer,
            $ctx->session,
            $ctx->url,
        );

        $historyCtrl = static fn(): InventoryHistoryController => new InventoryHistoryController(
            new InventoryHistoryRepository($ctx->db->pdo()),
            new ProductRepository($ctx->db->pdo()),
            $ctx->config,
            $ctx->renderer,
        );

        $r->addRoute('GET', '/products', RouteDefinition::authenticated($allRoles, static fn(Request $req, AuthenticatedUser $u): Response => $productCtrl()->index($req, $u)));
        $r->addRoute('GET', '/products/create', RouteDefinition::authenticated($adminAndStore, static fn(Request $req, AuthenticatedUser $u): Response => $productCtrl()->showCreateForm($req, $u)));
        $r->addRoute('POST', '/products/create', RouteDefinition::authenticated($adminAndStore, static fn(Request $req, AuthenticatedUser $u): Response => $productCtrl()->create($req, $u)));
        $r->addRoute('GET', '/products/{id:\d+}/edit', RouteDefinition::authenticated($adminAndStore, static fn(Request $req, AuthenticatedUser $u, array $v): Response => $productCtrl()->showEditForm($req, $u, Cast::int($v['id'] ?? 0))));
        $r->addRoute('POST', '/products/{id:\d+}/edit', RouteDefinition::authenticated($adminAndStore, static fn(Request $req, AuthenticatedUser $u, array $v): Response => $productCtrl()->update($req, $u, Cast::int($v['id'] ?? 0))));

        $r->addRoute('GET', '/receipts', RouteDefinition::authenticated($adminAndStore, static fn(Request $req, AuthenticatedUser $u): Response => $receiptCtrl()->index($req, $u)));
        $r->addRoute('POST', '/receipts', RouteDefinition::authenticated($adminAndStore, static fn(Request $req, AuthenticatedUser $u): Response => $receiptCtrl()->create($req, $u)));
        $r->addRoute('GET', '/inventory/history', RouteDefinition::authenticated($adminAndStore, static fn(Request $req, AuthenticatedUser $u): Response => $historyCtrl()->index($req, $u)));
    }
}
