<?php

declare(strict_types=1);

namespace App\Features\StockIssues;

use App\Features\AdminAmbulances\AmbulanceRepository;
use App\Features\Products\ProductRepository;
use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Auth\SessionManager;
use App\Shared\Config\AppConfig;
use App\Shared\Http\ErrorRenderer;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Http\TemplateRenderer;
use App\Shared\Http\UrlGenerator;
use App\Shared\Value\Cast;
use DateTimeImmutable;

final readonly class IssueController
{
    public function __construct(
        private IssueRepository $issues,
        private AmbulanceRepository $ambulances,
        private ProductRepository $products,
        private CreateIssueHandler $createHandler,
        private UpdateIssueHandler $updateHandler,
        private CancelIssueHandler $cancelHandler,
        private AppConfig $config,
        private TemplateRenderer $renderer,
        private ErrorRenderer $errorRenderer,
        private SessionManager $session,
        private UrlGenerator $url,
    ) {}

    public function index(Request $request, AuthenticatedUser $user): Response
    {
        $page = max(1, $request->queryInt('page', 1));
        $perPage = $this->config->paginationPerPage;
        $onlyUserId = $user->isCleaner() ? $user->id : null;
        $list = $this->issues->listIssues($onlyUserId, $page, $perPage);

        return Response::html(
            $this->renderer->render(
                'issues/index',
                [
                    'issues' => $list['items'],
                    'ambulances' => $this->ambulances->findActive(),
                    'products' => $this->products->findActiveProducts(),
                    'defaultDateTime' => (new DateTimeImmutable('now'))->format('Y-m-d\TH:i'),
                    'formInput' => [
                        'ambulance_id' => 0,
                        'product_id' => 0,
                        'quantity' => '',
                    ],
                    'page' => $list['page'],
                    'totalPages' => $list['totalPages'],
                    'errors' => [],
                ],
                currentUser: $user,
                flashSuccess: $this->session->pullFlashSuccess(),
                flashError: $this->session->pullFlashError(),
                pageTitle: 'Wydania do ambulansów',
            )
        );
    }

    public function create(Request $request, AuthenticatedUser $user): Response
    {
        $input = new IssueInput(
            ambulanceId: $request->bodyInt('ambulance_id'),
            productId: $request->bodyInt('product_id'),
            quantityRaw: $request->bodyString('quantity'),
            issuedAtRaw: $request->bodyString('issued_at'),
        );

        $errors = $this->createHandler->handle($user, $input);
        if ($errors !== []) {
            $perPage = $this->config->paginationPerPage;
            $onlyUserId = $user->isCleaner() ? $user->id : null;
            $list = $this->issues->listIssues($onlyUserId, 1, $perPage);

            return Response::html(
                $this->renderer->render(
                    'issues/index',
                    [
                        'issues' => $list['items'],
                        'ambulances' => $this->ambulances->findActive(),
                        'products' => $this->products->findActiveProducts(),
                        'defaultDateTime' => $input->issuedAtRaw !== '' ? $input->issuedAtRaw : (new DateTimeImmutable('now'))->format('Y-m-d\TH:i'),
                        'formInput' => [
                            'ambulance_id' => $input->ambulanceId,
                            'product_id' => $input->productId,
                            'quantity' => $input->quantityRaw,
                        ],
                        'page' => $list['page'],
                        'totalPages' => $list['totalPages'],
                        'errors' => $errors,
                    ],
                    currentUser: $user,
                    pageTitle: 'Wydania do ambulansów',
                ),
                422
            );
        }

        $this->session->flashSuccess('Zarejestrowano wydanie do ambulansu i pomniejszono stan magazynu.');
        return Response::redirect($this->url->to('/issues'));
    }

    public function showEditForm(Request $request, AuthenticatedUser $user, int $id): Response
    {
        $issue = $this->issues->findById($id);
        if ($issue === null) {
            return $this->errorRenderer->render(404, 'Nie znaleziono wydania.', $user);
        }
        if (!$this->canModify($user, $issue)) {
            return $this->errorRenderer->render(403, 'Nie możesz edytować cudzego wydania.', $user);
        }
        if (Cast::int($issue['is_cancelled'] ?? 0) === 1) {
            $this->session->flashError('Anulowanego wydania nie można edytować.');
            return Response::redirect($this->url->to('/issues'));
        }

        return Response::html(
            $this->renderer->render(
                'issues/form',
                [
                    'issue' => array_merge($issue, ['reason' => '']),
                    'ambulances' => $this->ambulances->findActiveOrId(Cast::int($issue['ambulance_id'] ?? 0)),
                    'products' => $this->products->findActiveOrId(Cast::int($issue['product_id'] ?? 0)),
                    'errors' => [],
                ],
                currentUser: $user,
                pageTitle: 'Edycja wydania #' . $id,
            )
        );
    }

    public function update(Request $request, AuthenticatedUser $user, int $id): Response
    {
        $issue = $this->issues->findById($id);
        if ($issue === null) {
            return $this->errorRenderer->render(404, 'Nie znaleziono wydania.', $user);
        }
        if (!$this->canModify($user, $issue)) {
            return $this->errorRenderer->render(403, 'Brak uprawnień do edycji tego wydania.', $user);
        }
        if (Cast::int($issue['is_cancelled'] ?? 0) === 1) {
            $this->session->flashError('Anulowanego wydania nie można edytować.');
            return Response::redirect($this->url->to('/issues'));
        }

        $input = new IssueInput(
            ambulanceId: $request->bodyInt('ambulance_id'),
            productId: $request->bodyInt('product_id'),
            quantityRaw: $request->bodyString('quantity'),
            issuedAtRaw: $request->bodyString('issued_at'),
            reason: $request->bodyString('reason'),
        );

        $errors = $this->updateHandler->handle($user, $id, $input);
        if ($errors !== []) {
            return Response::html(
                $this->renderer->render(
                    'issues/form',
                    [
                        'issue' => array_merge($issue, [
                            'ambulance_id' => $input->ambulanceId,
                            'product_id' => $input->productId,
                            'quantity' => $input->quantityRaw,
                            'issued_at' => $input->issuedAtRaw,
                            'reason' => $input->reason,
                        ]),
                        'ambulances' => $this->ambulances->findActiveOrId(Cast::int($issue['ambulance_id'] ?? 0)),
                        'products' => $this->products->findActiveOrId(Cast::int($issue['product_id'] ?? 0)),
                        'errors' => $errors,
                    ],
                    currentUser: $user,
                    pageTitle: 'Edycja wydania #' . $id,
                ),
                422
            );
        }

        $this->session->flashSuccess('Zaktualizowano wydanie i skorygowano stan magazynu.');
        return Response::redirect($this->url->to('/issues'));
    }

    public function cancel(Request $request, AuthenticatedUser $user, int $id): Response
    {
        $issue = $this->issues->findById($id);
        if ($issue === null) {
            return $this->errorRenderer->render(404, 'Nie znaleziono wydania.', $user);
        }
        if (!$this->canModify($user, $issue)) {
            return $this->errorRenderer->render(403, 'Brak uprawnień do anulowania tego wydania.', $user);
        }

        $errors = $this->cancelHandler->handle($user, $id, $request->bodyString('reason'));
        if ($errors !== []) {
            $this->session->flashError(Cast::join($errors));
        } else {
            $this->session->flashSuccess('Anulowano wydanie i zwrócono ilość do magazynu głównego.');
        }

        return Response::redirect($this->url->to('/issues'));
    }

    public function audit(Request $request, AuthenticatedUser $user, int $id): Response
    {
        $issue = $this->issues->findById($id);
        if ($issue === null) {
            return $this->errorRenderer->render(404, 'Nie znaleziono wydania.', $user);
        }
        if ($user->isCleaner() && Cast::int($issue['user_id'] ?? 0) !== $user->id) {
            return $this->errorRenderer->render(403, 'Brak dostępu do historii zmian cudzego wydania.', $user);
        }

        return Response::html(
            $this->renderer->render(
                'issues/audit',
                ['issue' => $issue, 'audits' => $this->issues->findAuditsForIssue($id)],
                currentUser: $user,
                pageTitle: 'Historia zmian wydania #' . $id,
            )
        );
    }

    private function canModify(AuthenticatedUser $user, array $issue): bool
    {
        return $user->isAdmin() || Cast::int($issue['user_id'] ?? 0) === $user->id;
    }
}
