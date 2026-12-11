<?php

declare(strict_types=1);

namespace App\Features\AdminAmbulances;

use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Auth\SessionManager;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Http\TemplateRenderer;
use App\Shared\Http\UrlGenerator;

final readonly class AmbulanceController
{
    public function __construct(
        private AmbulanceRepository $repository,
        private TemplateRenderer $renderer,
        private SessionManager $session,
        private UrlGenerator $url,
    ) {}

    public function index(Request $request, AuthenticatedUser $user): Response
    {
        $editId = $request->queryInt('edit', 0);
        return Response::html(
            $this->renderer->render(
                'admin/ambulances',
                [
                    'ambulances' => $this->repository->findAll(),
                    'editAmbulance' => $editId > 0 ? $this->repository->findById($editId) : null,
                    'errors' => [],
                ],
                currentUser: $user,
                flashSuccess: $this->session->pullFlashSuccess(),
                flashError: $this->session->pullFlashError(),
                pageTitle: 'Lista ambulansów',
            )
        );
    }

    public function create(Request $request, AuthenticatedUser $user): Response
    {
        $code = $request->bodyString('code');
        $reg = $request->bodyString('registration_number');
        $errors = $this->validate($code, $reg, null);

        if ($errors !== []) {
            return Response::html(
                $this->renderer->render(
                    'admin/ambulances',
                    [
                        'ambulances' => $this->repository->findAll(),
                        'editAmbulance' => null,
                        'errors' => $errors,
                    ],
                    currentUser: $user,
                    pageTitle: 'Lista ambulansow',
                ),
                422
            );
        }

        $this->repository->create($code, $reg);
        $this->session->flashSuccess('Dodano ambulans');
        return Response::redirect($this->url->to('/admin/ambulances'));
    }

    public function update(Request $request, AuthenticatedUser $user, int $id): Response
    {
        $existing = $this->repository->findById($id);
        if ($existing === null) {
            $this->session->flashError('Nie znaleziono ambulansu');
            return Response::redirect($this->url->to('/admin/ambulances'));
        }

        $code = $request->bodyString('code');
        $reg = $request->bodyString('registration_number');
        $isActive = $request->bodyBool('is_active');
        $errors = $this->validate($code, $reg, $id);

        if ($errors !== []) {
            return Response::html(
                $this->renderer->render(
                    'admin/ambulances',
                    [
                        'ambulances' => $this->repository->findAll(),
                        'editAmbulance' => $existing,
                        'errors' => $errors,
                    ],
                    currentUser: $user,
                    pageTitle: 'Lista ambulansow',
                ),
                422
            );
        }

        $this->repository->update($id, $code, $reg, $isActive);
        $this->session->flashSuccess('Zaktualizowano ambulans');
        return Response::redirect($this->url->to('/admin/ambulances'));
    }

    private function validate(string $code, string $reg, ?int $excludeId): array
    {
        $errors = [];
        if (mb_strlen($code, 'UTF-8') < 2 || mb_strlen($code, 'UTF-8') > 80) {
            $errors[] = 'Nazwa ambulansu musi mieć od 2 do 80 znakow';
        }
        if ($reg !== '' && mb_strlen($reg, 'UTF-8') > 32) {
            $errors[] = 'Nr rejestracyjny nie może przekraczac 32 znaków';
        }
        if ($code !== '' && $this->repository->existsCode($code, $excludeId)) {
            $errors[] = 'Ambulans o takiej nazwie juz istnieje';
        }
        return $errors;
    }
}
