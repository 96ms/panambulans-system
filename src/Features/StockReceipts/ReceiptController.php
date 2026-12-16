<?php

declare(strict_types=1);

namespace App\Features\StockReceipts;

use App\Features\Products\ProductRepository;
use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Auth\SessionManager;
use App\Shared\Config\AppConfig;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Http\TemplateRenderer;
use App\Shared\Http\UrlGenerator;
use DateTimeImmutable;

final readonly class ReceiptController
{
    public function __construct(
        private ReceiptRepository $receipts,
        private ProductRepository $products,
        private ReceiptHandler $handler,
        private AppConfig $config,
        private TemplateRenderer $renderer,
        private SessionManager $session,
        private UrlGenerator $url,
    ) {}

    public function index(Request $request, AuthenticatedUser $user): Response
    {
        $page = max(1, $request->queryInt('page', 1));
        $perPage = $this->config->paginationPerPage;
        $list = $this->receipts->listRecent($page, $perPage);

        return Response::html(
            $this->renderer->render(
                'receipts/index',
                [
                    'receipts' => $list['items'],
                    'products' => $this->products->findActiveProducts(),
                    'defaultDateTime' => (new DateTimeImmutable('now'))->format('Y-m-d\TH:i'),
                    'formInput' => [
                        'product_id' => 0,
                        'quantity' => '',
                        'is_correction' => false,
                        'note' => '',
                    ],
                    'page' => $list['page'],
                    'totalPages' => $list['totalPages'],
                    'errors' => [],
                ],
                currentUser: $user,
                flashSuccess: $this->session->pullFlashSuccess(),
                flashError: $this->session->pullFlashError(),
                pageTitle: 'Rejestr przyjęć magazynowych',
            )
        );
    }

    public function create(Request $request, AuthenticatedUser $user): Response
    {
        $input = new ReceiptInput(
            productId: $request->bodyInt('product_id'),
            quantityRaw: $request->bodyString('quantity'),
            receivedAtRaw: $request->bodyString('received_at'),
            isCorrection: $request->bodyBool('is_correction'),
            note: $request->bodyString('note'),
        );

        $errors = $this->handler->handle($user, $input);
        if ($errors !== []) {
            $perPage = $this->config->paginationPerPage;
            $list = $this->receipts->listRecent(1, $perPage);
            return Response::html(
                $this->renderer->render(
                    'receipts/index',
                    [
                        'receipts' => $list['items'],
                        'products' => $this->products->findActiveProducts(),
                        'defaultDateTime' => $input->receivedAtRaw !== '' ? $input->receivedAtRaw : (new DateTimeImmutable('now'))->format('Y-m-d\TH:i'),
                        'formInput' => [
                            'product_id' => $input->productId,
                            'quantity' => $input->quantityRaw,
                            'is_correction' => $input->isCorrection,
                            'note' => $input->note,
                        ],
                        'page' => $list['page'],
                        'totalPages' => $list['totalPages'],
                        'errors' => $errors,
                    ],
                    currentUser: $user,
                    pageTitle: 'Rejestr przyjęć magazynowych',
                ),
                422
            );
        }

        $this->session->flashSuccess('Zarejestrowano operację przyjęcia i zaktualizowano stan magazynu.');
        return Response::redirect($this->url->to('/receipts'));
    }
}
