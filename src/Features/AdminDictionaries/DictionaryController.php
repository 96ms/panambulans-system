<?php

declare(strict_types=1);

namespace App\Features\AdminDictionaries;

use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Auth\SessionManager;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Http\TemplateRenderer;
use App\Shared\Http\UrlGenerator;
use App\Shared\Value\Cast;

final readonly class DictionaryController
{
    public function __construct(
        private DictionaryRepository $repository,
        private DictionaryHandler $handler,
        private TemplateRenderer $renderer,
        private SessionManager $session,
        private UrlGenerator $url,
    ) {}

    public function index(Request $request, AuthenticatedUser $user): Response
    {
        return Response::html(
            $this->renderer->render(
                'admin/dictionaries',
                [
                    'categories' => $this->repository->allCategories(),
                    'units' => $this->repository->allUnits(),
                    'sections' => $this->repository->allCleaningSections(),
                    'tasks' => $this->repository->allCleaningTasks(),
                ],
                currentUser: $user,
                flashSuccess: $this->session->pullFlashSuccess(),
                flashError: $this->session->pullFlashError(),
                pageTitle: 'Słowniki systemowe',
            )
        );
    }

    public function createCategory(Request $request): Response
    {
        $errors = $this->handler->createCategory(new CategoryInput($request->bodyString('name')));
        return $this->redirectWithFlash($errors, 'Dodano kategorię produktu.');
    }

    public function updateCategory(Request $request, int $id): Response
    {
        $errors = $this->handler->updateCategory($id, new CategoryInput($request->bodyString('name'), $request->bodyBool('is_active')));
        return $this->redirectWithFlash($errors, 'Zaktualizowano kategorię.');
    }

    public function createUnit(Request $request): Response
    {
        $errors = $this->handler->createUnit(new UnitInput($request->bodyString('name'), $request->bodyString('symbol')));
        return $this->redirectWithFlash($errors, 'Dodano jednostkę miary.');
    }

    public function updateUnit(Request $request, int $id): Response
    {
        $errors = $this->handler->updateUnit($id, new UnitInput($request->bodyString('name'), $request->bodyString('symbol'), $request->bodyBool('is_active')));
        return $this->redirectWithFlash($errors, 'Zaktualizowano jednostkę miary.');
    }

    public function createSection(Request $request): Response
    {
        $errors = $this->handler->createSection(new SectionInput(
            $request->bodyString('name'),
            $request->bodyString('description'),
            $request->bodyBool('is_required'),
            $request->bodyInt('sort_order', 100),
        ));
        return $this->redirectWithFlash($errors, 'Dodano sekcję listy kontrolnej.');
    }

    public function updateSection(Request $request, int $id): Response
    {
        $errors = $this->handler->updateSection($id, new SectionInput(
            $request->bodyString('name'),
            $request->bodyString('description'),
            $request->bodyBool('is_required'),
            $request->bodyInt('sort_order', 100),
            $request->bodyBool('is_active'),
        ));
        return $this->redirectWithFlash($errors, 'Zaktualizowano sekcję listy kontrolnej.');
    }

    public function createTask(Request $request): Response
    {
        $errors = $this->handler->createTask(new TaskInput(
            $request->bodyInt('section_id'),
            $request->bodyString('name'),
            $request->bodyBool('is_periodic'),
            $request->bodyInt('sort_order', 100),
        ));
        return $this->redirectWithFlash($errors, 'Dodano czynność sprzątania.');
    }

    public function updateTask(Request $request, int $id): Response
    {
        $errors = $this->handler->updateTask($id, new TaskInput(
            $request->bodyInt('section_id'),
            $request->bodyString('name'),
            $request->bodyBool('is_periodic'),
            $request->bodyInt('sort_order', 100),
            $request->bodyBool('is_active'),
        ));
        return $this->redirectWithFlash($errors, 'Zaktualizowano czynność.');
    }

    private function redirectWithFlash(array $errors, string $successMessage): Response
    {
        if ($errors !== []) {
            $this->session->flashError(Cast::join($errors));
        } else {
            $this->session->flashSuccess($successMessage);
        }

        return Response::redirect($this->url->to('/admin/dictionaries'));
    }
}
