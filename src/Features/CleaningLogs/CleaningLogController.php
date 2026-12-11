<?php

declare(strict_types=1);

namespace App\Features\CleaningLogs;

use App\Features\AdminAmbulances\AmbulanceRepository;
use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Auth\SessionManager;
use App\Shared\Config\AppConfig;
use App\Shared\Http\ErrorRenderer;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Http\TemplateRenderer;
use App\Shared\Http\UrlGenerator;
use DateTimeImmutable;

final readonly class CleaningLogController
{
    public function __construct(
        private CleaningLogRepository $logs,
        private AmbulanceRepository $ambulances,
        private CleaningLogHandler $handler,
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
        $onlyUserId = $user->isAdmin() ? null : $user->id;
        $list = $this->logs->listLogs($onlyUserId, $page, $perPage);

        return Response::html(
            $this->renderer->render(
                'cleaning/index',
                [
                    'logs' => $list['items'],
                    'page' => $page,
                    'totalPages' => max(1, (int) ceil($list['total'] / $perPage)),
                ],
                currentUser: $user,
                flashSuccess: $this->session->pullFlashSuccess(),
                flashError: $this->session->pullFlashError(),
                pageTitle: 'Karty sprzatania',
            )
        );
    }

    public function showCreateForm(Request $request, AuthenticatedUser $user): Response
    {
        return Response::html(
            $this->renderer->render(
                'cleaning/form',
                [
                    'log' => null,
                    'selectedTaskIds' => [],
                    'ambulances' => $this->ambulances->findActive(),
                    'checklist' => $this->logs->getActiveChecklistGrouped(),
                    'defaultDate' => (new DateTimeImmutable('now'))->format('Y-m-d'),
                    'errors' => [],
                ],
                currentUser: $user,
                pageTitle: 'Nowa karta sprzatania',
            )
        );
    }

    public function create(Request $request, AuthenticatedUser $user): Response
    {
        $input = new CleaningLogInput(
            ambulanceId: $request->bodyInt('ambulance_id'),
            workDate: $request->bodyString('work_date'),
            startedAt: $request->bodyString('started_at'),
            endedAt: $request->bodyString('ended_at'),
            endsNextDay: $request->bodyBool('ends_next_day'),
            selectedTaskIds: $request->bodyIntList('tasks'),
            notes: $request->bodyString('notes'),
        );

        $errors = $this->handler->create($user, $input);
        if ($errors !== []) {
            return Response::html(
                $this->renderer->render(
                    'cleaning/form',
                    [
                        'log' => [
                            'ambulance_id' => $input->ambulanceId,
                            'work_date' => $input->workDate,
                            'started_at' => $input->startedAt,
                            'ended_at' => $input->endedAt,
                            'ends_next_day' => $input->endsNextDay ? 1 : 0,
                            'notes' => $input->notes,
                        ],
                        'selectedTaskIds' => $input->selectedTaskIds,
                        'ambulances' => $this->ambulances->findActive(),
                        'checklist' => $this->logs->getActiveChecklistGrouped(),
                        'defaultDate' => $input->workDate,
                        'errors' => $errors,
                    ],
                    currentUser: $user,
                    pageTitle: 'Nowa karta sprzatania',
                ),
                422
            );
        }

        $this->session->flashSuccess('Zapisano karte sprzatania i wyliczono czas pracy');
        return Response::redirect($this->url->to('/cleaning'));
    }

    public function showEditForm(Request $request, AuthenticatedUser $user, int $id): Response
    {
        $log = $this->logs->findById($id);
        if ($log === null) {
            return $this->errorRenderer->render(404, 'Nie znaleziono karty sprzatania', $user);
        }

        if (!$this->canModify($user, $log)) {
            return $this->errorRenderer->render(403, 'Nie mozesz edytowac cudzej karty sprzatania', $user);
        }

        return Response::html(
            $this->renderer->render(
                'cleaning/form',
                [
                    'log' => $log,
                    'selectedTaskIds' => $this->logs->findSelectedTaskIds($id),
                    'ambulances' => $this->ambulances->findAll(),
                    'checklist' => $this->logs->getActiveChecklistGrouped(),
                    'defaultDate' => (string) $log['work_date'],
                    'errors' => [],
                ],
                currentUser: $user,
                pageTitle: 'Edycja karty sprzątania #' . $id,
            )
        );
    }

    public function update(Request $request, AuthenticatedUser $user, int $id): Response
    {
        $log = $this->logs->findById($id);
        if ($log === null) {
            return $this->errorRenderer->render(404, 'Nie znaleziono karty sprzątania', $user);
        }

        if (!$this->canModify($user, $log)) {
            return $this->errorRenderer->render(403, 'Brak permsow do edycji tej karty', $user);
        }

        $input = new CleaningLogInput(
            ambulanceId: $request->bodyInt('ambulance_id'),
            workDate: $request->bodyString('work_date'),
            startedAt: $request->bodyString('started_at'),
            endedAt: $request->bodyString('ended_at'),
            endsNextDay: $request->bodyBool('ends_next_day'),
            selectedTaskIds: $request->bodyIntList('tasks'),
            notes: $request->bodyString('notes'),
        );

        $errors = $this->handler->update($user, $id, $input);
        if ($errors !== []) {
            return Response::html(
                $this->renderer->render(
                    'cleaning/form',
                    [
                        'log' => array_merge($log, [
                            'ambulance_id' => $input->ambulanceId,
                            'work_date' => $input->workDate,
                            'started_at' => $input->startedAt,
                            'ended_at' => $input->endedAt,
                            'ends_next_day' => $input->endsNextDay ? 1 : 0,
                            'notes' => $input->notes,
                        ]),
                        'selectedTaskIds' => $input->selectedTaskIds,
                        'ambulances' => $this->ambulances->findAll(),
                        'checklist' => $this->logs->getActiveChecklistGrouped(),
                        'defaultDate' => $input->workDate,
                        'errors' => $errors,
                    ],
                    currentUser: $user,
                    pageTitle: 'Edycja karty sprzątania #' . $id,
                ),
                422
            );
        }

        $this->session->flashSuccess('Zaktualizowano karte sprzątania i zapisano historię zmian');
        return Response::redirect($this->url->to('/cleaning'));
    }

    public function audit(Request $request, AuthenticatedUser $user, int $id): Response
    {
        $log = $this->logs->findById($id);
        if ($log === null) {
            return $this->errorRenderer->render(404, 'Nie znaleziono karty sprzątania', $user);
        }

        if (!$user->isAdmin() && ((int) $log['user_id']) !== $user->id) {
            return $this->errorRenderer->render(403, 'Brak dostępu do historii tej karty', $user);
        }

        return Response::html(
            $this->renderer->render(
                'cleaning/audit',
                [
                    'log' => $log,
                    'audits' => $this->logs->findAudits($id),
                ],
                currentUser: $user,
                pageTitle: 'Historia zmian karty #' . $id,
            )
        );
    }

    private function canModify(AuthenticatedUser $user, array $log): bool
    {
        return $user->isAdmin() || ((int) $log['user_id']) === $user->id;
    }
}
