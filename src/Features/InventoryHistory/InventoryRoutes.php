<?php

declare(strict_types=1);

namespace App\Features\Products;

use App\App\AppContext;
use App\App\RouteDefinition;
use App\Features\AdminDictionaries\DictionaryRepository;
use App\Features\InventoryHistory\InventoryHistoryController;
use App\Features\InventoryHistory\InventoryHistoryRepository;
use App\Features\StockReceipts\ReceiptController;
use App\Features\StockReceipts\ReceiptHandler;
use App\Features\StockReceipts\ReceiptRepository;
use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\UserRole;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use FastRoute\RouteCollector;

final class InventoryRoutes {
    public static function register(RouteCollector $r, AppContext $ctx): void {
        $allRoles = [UserRole::Admin, UserRole::Storekeeper, UserRole::Cleaner];
        $adminAndStore = [UserRole::Admin, UserRole::Storekeeper];

        $productCtrl = static fn (): ProductController => new ProductController(
            new ProductRepository($ctx->pdo),
            new DictionaryRepository($ctx->pdo),
            $ctx->config,
            $ctx->renderer,
            $ctx->errorRenderer,
            $ctx->session,
            $ctx->url,
        );

        $receiptCtrl = static fn (): ReceiptController => new ReceiptController(
            new ReceiptRepository($ctx->pdo),
            new ProductRepository($ctx->pdo),
            new ReceiptHandler($ctx->pdo, $ctx->config),
            $ctx->config,
            $ctx->renderer,
            $ctx->session,
            $ctx->url,
        );

        $historyCtrl = static fn (): InventoryHistoryController => new InventoryHistoryController(
            new InventoryHistoryRepository($ctx->pdo),
            new ProductRepository($ctx->pdo),
            $ctx->config,
            $ctx->renderer,
        );

        $r->addRoute('GET', '/products', new RouteDefinition(true, $allRoles, fn (Request $req, ?AuthenticatedUser $u): Response => $productCtrl()->index($req, $u)));
        $r->addRoute('GET', '/products/create', new RouteDefinition(true, $adminAndStore, fn (Request $req, ?AuthenticatedUser $u): Response => $productCtrl()->showCreateForm($req, $u)));
        $r->addRoute('POST', '/products/create', new RouteDefinition(true, $adminAndStore, fn (Request $req, ?AuthenticatedUser $u): Response => $productCtrl()->create($req, $u)));
        $r->addRoute('GET', '/products/{id:\d+}/edit', new RouteDefinition(true, $adminAndStore, fn (Request $req, ?AuthenticatedUser $u, array $v): Response => $productCtrl()->showEditForm($req, $u, (int) $v['id'])));
        $r->addRoute('POST', '/products/{id:\d+}/edit', new RouteDefinition(true, $adminAndStore, fn (Request $req, ?AuthenticatedUser $u, array $v): Response => $productCtrl()->update($req, $u, (int) $v['id'])));

        $r->addRoute('GET', '/receipts', new RouteDefinition(true, $adminAndStore, fn (Request $req, ?AuthenticatedUser $u): Response => $receiptCtrl()->index($req, $u)));
        $r->addRoute('POST', '/receipts', new RouteDefinition(true, $adminAndStore, fn (Request $req, ?AuthenticatedUser $u): Response => $receiptCtrl()->create($req, $u)));
        $r->addRoute('GET', '/inventory/history', new RouteDefinition(true, $adminAndStore, fn (Request $req, ?AuthenticatedUser $u): Response => $historyCtrl()->index($req, $u)));
    }
}