<?php

declare(strict_types=1);

namespace App\Features\AdminDictionaries;

use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Auth\SessionManager;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Http\TemplateRenderer;
use App\Shared\Http\UrlGenerator;

final readonly class DictionaryController {
    public function __construct(
        private DictionaryRepository $repository,
        private TemplateRenderer $renderer,
        private SessionManager $session,
        private UrlGenerator $url,
    ) {

    }

    public function index(Request $request, AuthenticatedUser $user): Response{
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
                pageTitle: 'Slowniki systemowe',
            )
        );
    }

    public function createCategory(Request $request, AuthenticatedUser $user): Response{
        $name = $request->bodyString('name');
        if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 100) {
            $this->session->flashError('Nazwa kategorii musi mieć od 2 do 100 znaków');
        } elseif ($this->repository->categoryExists($name)) {
            $this->session->flashError('Taka kategoria już istnieje');
        } else {
            $this->repository->createCategory($name);
            $this->session->flashSuccess('Dodano kategorie produktu');
        }

        return Response::redirect($this->url->to('/admin/dictionaries'));
    }

    public function updateCategory(Request $request, AuthenticatedUser $user, int $id): Response{
        $name = $request->bodyString('name');
        $active = $request->bodyBool('is_active');
        if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 100) {
            $this->session->flashError('Nazwa kategorii musi mieć od 2 do 100 znaków');
        } elseif ($this->repository->categoryExists($name, $id)) {
            $this->session->flashError('Taka kategoria już istnieje');
        } else {
            $this->repository->updateCategory($id, $name, $active);
            $this->session->flashSuccess('Zaktualizowano kategorie');
        }

        return Response::redirect($this->url->to('/admin/dictionaries'));
    }

    public function createUnit(Request $request, AuthenticatedUser $user): Response {
        $name = $request->bodyString('name');
        $symbol = $request->bodyString('symbol');
        if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 50 || $symbol === '' || mb_strlen($symbol, 'UTF-8') > 20) {
            $this->session->flashError('Podaj poprawną nazwę jednostki (2-50 znakow) i symbol (1-20 znakow)');
        } elseif ($this->repository->unitExists($name, $symbol)) {
            $this->session->flashError('Jednostka o takiej nazwie lub symbolu już istniej');
        } else {
            $this->repository->createUnit($name, $symbol);
            $this->session->flashSuccess('Dodano jednostkę miary');
        }

        return Response::redirect($this->url->to('/admin/dictionaries'));
    }

    public function updateUnit(Request $request, AuthenticatedUser $user, int $id): Response {
        $name = $request->bodyString('name');
        $symbol = $request->bodyString('symbol');
        $active = $request->bodyBool('is_active');
        if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 50 || $symbol === '' || mb_strlen($symbol, 'UTF-8') > 20) {
            $this->session->flashError('Podaj poprawną nazwę jednostki i symbol');
        } elseif ($this->repository->unitExists($name, $symbol, $id)) {
            $this->session->flashError('Jednostka o takiej nazwie lub symbolu już istnieje');
        } else {
            $this->repository->updateUnit($id, $name, $symbol, $active);
            $this->session->flashSuccess('Zaktualizowano jednostkę miary');
        }

        return Response::redirect($this->url->to('/admin/dictionaries'));
    }

    public function createSection(Request $request, AuthenticatedUser $user): Response
    {
        $name = $request->bodyString('name');
        $description = $request->bodyString('description');
        $isRequired = $request->bodyBool('is_required');
        $sortOrder = max(1, $request->bodyInt('sort_order', 100));

        if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 120) {
            $this->session->flashError('Nazwa sekcji musi mieć od 2 do 120 znaków');
        } elseif ($this->repository->cleaningSectionExists($name)) {
            $this->session->flashError('Sekcja o takiej nazwie już istnieje');
        } else {
            $this->repository->createCleaningSection($name, $description, $isRequired, $sortOrder);
            $this->session->flashSuccess('Dodano sekcję listy kontrolnej');
        }

        return Response::redirect($this->url->to('/admin/dictionaries'));
    }

    public function updateSection(Request $request, AuthenticatedUser $user, int $id): Response
    {
        $name = $request->bodyString('name');
        $description = $request->bodyString('description');
        $isRequired = $request->bodyBool('is_required');
        $sortOrder = max(1, $request->bodyInt('sort_order', 100));
        $isActive = $request->bodyBool('is_active');

        if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 120) {
            $this->session->flashError('Nazwa sekcji musi mieć od 2 do 120 znaków');
        } elseif ($this->repository->cleaningSectionExists($name, $id)) {
            $this->session->flashError('Sekcja o takiej nazwie już istnieje');
        } else {
            $this->repository->updateCleaningSection($id, $name, $description, $isRequired, $sortOrder, $isActive);
            $this->session->flashSuccess('Zaktualizowano sekcję listy kontrolnej');
        }

        return Response::redirect($this->url->to('/admin/dictionaries'));
    }

    public function createTask(Request $request, AuthenticatedUser $user): Response {
        $sectionId = $request->bodyInt('section_id');
        $name = $request->bodyString('name');
        $isPeriodic = $request->bodyBool('is_periodic');
        $sortOrder = max(1, $request->bodyInt('sort_order', 100));

        if (!$this->repository->sectionExistsById($sectionId) || mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 255) {
            $this->session->flashError('Wybierz sekcję i podaj nazwę czynności (2-255 znakow)');
        } elseif ($this->repository->cleaningTaskExists($sectionId, $name)) {
            $this->session->flashError('Taka czynnosc juz istnieje w wybranej sekcji');
        } else {
            $this->repository->createCleaningTask($sectionId, $name, $isPeriodic, $sortOrder);
            $this->session->flashSuccess('Dodano czynnosc sprzatania');
        }

        return Response::redirect($this->url->to('/admin/dictionaries'));
    }

    public function updateTask(Request $request, AuthenticatedUser $user, int $id): Response {
        $sectionId = $request->bodyInt('section_id');
        $name = $request->bodyString('name');
        $isPeriodic = $request->bodyBool('is_periodic');
        $sortOrder = max(1, $request->bodyInt('sort_order', 100));
        $isActive = $request->bodyBool('is_active');

        if (!$this->repository->sectionExistsById($sectionId) || mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 255) {
            $this->session->flashError('Podaj poprawną sekcję i nazwę czynnosci');
        } elseif ($this->repository->cleaningTaskExists($sectionId, $name, $id)) {
            $this->session->flashError('Taka czynnosc juz istnieje w wybranej sekcji');
        } else {
            $this->repository->updateCleaningTask($id, $sectionId, $name, $isPeriodic, $sortOrder, $isActive);
            $this->session->flashSuccess('Zaktualizowano czynnosc');
        }

        return Response::redirect($this->url->to('/admin/dictionaries'));
    }
}