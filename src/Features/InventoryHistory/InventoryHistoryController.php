<?php

declare(strict_types=1);

namespace App\Features\InventoryHistory;

use App\Features\Products\ProductRepository;
use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\AppConfig;
use App\Shared\Config\InventoryOperationType;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Http\TemplateRenderer;
use DateTimeImmutable;

final readonly class InventoryHistoryController
{
    public function __construct(
        private InventoryHistoryRepository $history,
        private ProductRepository $products,
        private AppConfig $config,
        private TemplateRenderer $renderer,
    ) {}

    public function index(Request $request, AuthenticatedUser $user): Response
    {
        $productId = $request->queryInt('product_id', 0);
        $opType = InventoryOperationType::tryFrom($request->queryString('operation_type'));
        $dateFrom = $this->validDate($request->queryString('date_from'));
        $dateTo = $this->validDate($request->queryString('date_to'));

        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $page = max(1, $request->queryInt('page', 1));
        $perPage = $this->config->paginationPerPage;

        $result = $this->history->search($productId, $opType, $dateFrom, $dateTo, $page, $perPage);

        return Response::html(
            $this->renderer->render(
                'inventory/history',
                [
                    'items' => $result['items'],
                    'products' => $this->products->findAllForFilter(),
                    'operationTypes' => InventoryOperationType::cases(),
                    'productId' => $productId,
                    'operationType' => $opType instanceof InventoryOperationType ? $opType->value : '',
                    'dateFrom' => $dateFrom,
                    'dateTo' => $dateTo,
                    'page' => $result['page'],
                    'totalPages' => $result['totalPages'],
                ],
                currentUser: $user,
                pageTitle: 'Historia operacji magazynowych',
            )
        );
    }

    private function validDate(string $val): string
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $val) !== 1) {
            return '';
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $val);
        return ($parsed !== false && $parsed->format('Y-m-d') === $val) ? $val : '';
    }
}
