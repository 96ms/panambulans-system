<?php

declare(strict_types=1);

namespace App\Features\Products;

use App\Features\AdminDictionaries\DictionaryRepository;
use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Auth\SessionManager;
use App\Shared\Config\AppConfig;
use App\Shared\Config\ProductStatusFilter;
use App\Shared\Http\ErrorRenderer;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Http\TemplateRenderer;
use App\Shared\Http\UrlGenerator;
use App\Shared\Value\Cast;

final readonly class ProductController
{
    public function __construct(
        private ProductRepository $products,
        private DictionaryRepository $dictionaries,
        private ProductHandler $handler,
        private AppConfig $config,
        private TemplateRenderer $renderer,
        private ErrorRenderer $errorRenderer,
        private SessionManager $session,
        private UrlGenerator $url,
    ) {}

    public function index(Request $request, AuthenticatedUser $user): Response
    {
        $q = $request->queryString('q');
        $categoryId = $request->queryInt('category_id', 0);
        $status = ProductStatusFilter::fromInput($request->queryString('status', ProductStatusFilter::Active->value));
        $page = max(1, $request->queryInt('page', 1));
        $perPage = $this->config->paginationPerPage;

        $result = $this->products->search($q, $categoryId, $status, $page, $perPage);

        return Response::html(
            $this->renderer->render(
                'products/index',
                [
                    'items' => $result['items'],
                    'categories' => $this->dictionaries->allCategories(),
                    'q' => $q,
                    'categoryId' => $categoryId,
                    'status' => $status->value,
                    'page' => $result['page'],
                    'totalPages' => $result['totalPages'],
                ],
                currentUser: $user,
                flashSuccess: $this->session->pullFlashSuccess(),
                flashError: $this->session->pullFlashError(),
                pageTitle: 'Magazyn główny: produkty',
            )
        );
    }

    public function showCreateForm(Request $request, AuthenticatedUser $user): Response
    {
        return Response::html(
            $this->renderer->render(
                'products/form',
                [
                    'product' => null,
                    'categories' => $this->dictionaries->activeCategories(),
                    'units' => $this->dictionaries->activeUnits(),
                    'errors' => [],
                ],
                currentUser: $user,
                pageTitle: 'Nowy produkt',
            )
        );
    }

    public function create(Request $request, AuthenticatedUser $user): Response
    {
        $input = $this->extractInput($request);
        $errors = $this->handler->create($input);

        if ($errors !== []) {
            return Response::html(
                $this->renderer->render(
                    'products/form',
                    [
                        'product' => $this->inputToView($input),
                        'categories' => $this->dictionaries->activeCategories(),
                        'units' => $this->dictionaries->activeUnits(),
                        'errors' => $errors,
                    ],
                    currentUser: $user,
                    pageTitle: 'Nowy produkt',
                ),
                422
            );
        }

        $this->session->flashSuccess('Dodano produkt do kartoteki.');
        return Response::redirect($this->url->to('/products'));
    }

    public function showEditForm(Request $request, AuthenticatedUser $user, int $id): Response
    {
        $product = $this->products->findById($id);
        if ($product === null) {
            return $this->errorRenderer->render(404, 'Nie znaleziono produktu.', $user);
        }

        return Response::html(
            $this->renderer->render(
                'products/form',
                [
                    'product' => $product,
                    'categories' => $this->dictionaries->activeCategoriesOrId(Cast::int($product['category_id'] ?? 0)),
                    'units' => $this->dictionaries->activeUnitsOrId(Cast::int($product['unit_id'] ?? 0)),
                    'errors' => [],
                ],
                currentUser: $user,
                pageTitle: 'Edycja produktu',
            )
        );
    }

    public function update(Request $request, AuthenticatedUser $user, int $id): Response
    {
        $existing = $this->products->findById($id);
        if ($existing === null) {
            return $this->errorRenderer->render(404, 'Nie znaleziono produktu.', $user);
        }

        $input = $this->extractInput($request);
        $errors = $this->handler->update($id, $input);

        if ($errors !== []) {
            return Response::html(
                $this->renderer->render(
                    'products/form',
                    [
                        'product' => array_merge($existing, $this->inputToView($input)),
                        'categories' => $this->dictionaries->activeCategoriesOrId(Cast::int($existing['category_id'] ?? 0)),
                        'units' => $this->dictionaries->activeUnitsOrId(Cast::int($existing['unit_id'] ?? 0)),
                        'errors' => $errors,
                    ],
                    currentUser: $user,
                    pageTitle: 'Edycja produktu',
                ),
                422
            );
        }

        $this->session->flashSuccess('Zaktualizowano kartotekę produktu.');
        return Response::redirect($this->url->to('/products'));
    }

    private function extractInput(Request $request): ProductInput
    {
        return new ProductInput(
            name: $request->bodyString('name'),
            categoryId: $request->bodyInt('category_id'),
            unitId: $request->bodyInt('unit_id'),
            description: $request->bodyString('description'),
            isActive: $request->bodyBool('is_active'),
        );
    }

    private function inputToView(ProductInput $input): array
    {
        return [
            'name' => $input->name,
            'category_id' => $input->categoryId,
            'unit_id' => $input->unitId,
            'description' => $input->description,
            'is_active' => $input->isActive ? 1 : 0,
        ];
    }
}
