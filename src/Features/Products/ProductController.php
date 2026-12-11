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

final readonly class ProductController
{
    public function __construct(
        private ProductRepository $products,
        private DictionaryRepository $dictionaries,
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
        $totalPages = max(1, (int) ceil($result['total'] / $perPage));

        return Response::html(
            $this->renderer->render(
                'products/index',
                [
                    'items' => $result['items'],
                    'categories' => $this->dictionaries->allCategories(),
                    'q' => $q,
                    'categoryId' => $categoryId,
                    'status' => $status->value,
                    'page' => $page,
                    'totalPages' => $totalPages,
                ],
                currentUser: $user,
                flashSuccess: $this->session->pullFlashSuccess(),
                flashError: $this->session->pullFlashError(),
                pageTitle: 'Magazyn głowny: produkty',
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
        $name = $request->bodyString('name');
        $categoryId = $request->bodyInt('category_id');
        $unitId = $request->bodyInt('unit_id');
        $description = $request->bodyString('description');
        $isActive = $request->bodyBool('is_active');

        $errors = $this->validate($name, $categoryId, $unitId, $description, null);
        if ($errors !== []) {
            return Response::html(
                $this->renderer->render(
                    'products/form',
                    [
                        'product' => [
                            'name' => $name,
                            'category_id' => $categoryId,
                            'unit_id' => $unitId,
                            'description' => $description,
                            'is_active' => $isActive ? 1 : 0,
                        ],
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

        $this->products->create($name, $categoryId, $unitId, $description, $isActive);
        $this->session->flashSuccess('Dodano produkt do kartoteki');
        return Response::redirect($this->url->to('/products'));
    }

    public function showEditForm(Request $request, AuthenticatedUser $user, int $id): Response
    {
        $product = $this->products->findById($id);
        if ($product === null) {
            return $this->errorRenderer->render(404, 'Nie znaleziono produktu', $user);
        }

        return Response::html(
            $this->renderer->render(
                'products/form',
                [
                    'product' => $product,
                    'categories' => $this->dictionaries->allCategories(),
                    'units' => $this->dictionaries->allUnits(),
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
            return $this->errorRenderer->render(404, 'Nie znaleziono produktu', $user);
        }

        $name = $request->bodyString('name');
        $categoryId = $request->bodyInt('category_id');
        $unitId = $request->bodyInt('unit_id');
        $description = $request->bodyString('description');
        $isActive = $request->bodyBool('is_active');

        $errors = $this->validate($name, $categoryId, $unitId, $description, $existing);
        if ($errors !== []) {
            return Response::html(
                $this->renderer->render(
                    'products/form',
                    [
                        'product' => array_merge($existing, [
                            'name' => $name,
                            'category_id' => $categoryId,
                            'unit_id' => $unitId,
                            'description' => $description,
                            'is_active' => $isActive ? 1 : 0,
                        ]),
                        'categories' => $this->dictionaries->allCategories(),
                        'units' => $this->dictionaries->allUnits(),
                        'errors' => $errors,
                    ],
                    currentUser: $user,
                    pageTitle: 'Edycja produktu',
                ),
                422
            );
        }

        $this->products->update($id, $name, $categoryId, $unitId, $description, $isActive);
        $this->session->flashSuccess('Zaktualizowano kartotekę produktu');
        return Response::redirect($this->url->to('/products'));
    }

    private function validate(string $name, int $categoryId, int $unitId, string $description, ?array $existing): array
    {
        $errors = [];
        if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 180) {
            $errors[] = 'Nazwa produktu musi mieć od 2 do 180 znakow';
        }
        if (mb_strlen($description, 'UTF-8') > $this->config->longTextMaxLength) {
            $errors[] = sprintf('Opis może mieć maksymalnie %d znakow', $this->config->longTextMaxLength);
        }

        $sameCat = $existing !== null && ((int) $existing['category_id']) === $categoryId;
        if (!$sameCat && !$this->products->activeCategoryExists($categoryId)) {
            $errors[] = 'Wybierz aktywną kategorię produktu';
        }

        $sameUnit = $existing !== null && ((int) $existing['unit_id']) === $unitId;
        if (!$sameUnit && !$this->products->activeUnitExists($unitId)) {
            $errors[] = 'Wybierz aktywną jednostkę miary';
        }

        return $errors;
    }
}
