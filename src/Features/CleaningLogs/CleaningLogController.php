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
use App\Shared\Value\Cast;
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
                    'page' => $list['page'],
                    'totalPages' => $list['totalPages'],
                ],
                currentUser: $user,
                flashSuccess: $this->session->pullFlashSuccess(),
                flashError: $this->session->pullFlashError(),
                pageTitle: 'Karty sprzątania',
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
                pageTitle: 'Nowa karta sprzątania',
            )
        );
    }

    public function create(Request $request, AuthenticatedUser $user): Response
    {
        $input = $this->extractInput($request);
        $errors = $this->handler->create($user, $input);

        if ($errors !== []) {
            return Response::html(
                $this->renderer->render(
                    'cleaning/form',
                    [
                        'log' => $this->inputToView($input),
                        'selectedTaskIds' => $input->selectedTaskIds,
                        'ambulances' => $this->ambulances->findActive(),
                        'checklist' => $this->logs->getActiveChecklistGrouped(),
                        'defaultDate' => $input->workDate,
                        'errors' => $errors,
                    ],
                    currentUser: $user,
                    pageTitle: 'Nowa karta sprzątania',
                ),
                422
            );
        }

        $this->session->flashSuccess('Zapisano kartę sprzątania i wyliczono czas pracy.');
        return Response::redirect($this->url->to('/cleaning'));
    }

    public function showEditForm(Request $request, AuthenticatedUser $user, int $id): Response
    {
        $log = $this->logs->findById($id);
        if ($log === null) {
            return $this->errorRenderer->render(404, 'Nie znaleziono karty sprzątania.', $user);
        }
        if (!$this->canModify($user, $log)) {
            return $this->errorRenderer->render(403, 'Nie możesz edytować cudzej karty sprzątania.', $user);
        }

        $selectedTaskIds = $this->logs->findSelectedTaskIds($id);

        return Response::html(
            $this->renderer->render(
                'cleaning/form',
                [
                    'log' => $log,
                    'selectedTaskIds' => $selectedTaskIds,
                    'ambulances' => $this->ambulances->findActiveOrId(Cast::int($log['ambulance_id'] ?? 0)),
                    'checklist' => $this->logs->getChecklistIncludingTaskIds($selectedTaskIds),
                    'defaultDate' => Cast::string($log['work_date'] ?? ''),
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
            return $this->errorRenderer->render(404, 'Nie znaleziono karty sprzątania.', $user);
        }
        if (!$this->canModify($user, $log)) {
            return $this->errorRenderer->render(403, 'Brak uprawnień do edycji tej karty sprzątania.', $user);
        }

        $input = $this->extractInput($request);
        $errors = $this->handler->update($user, $id, $input);

        if ($errors !== []) {
            $mergedIds = [];
            foreach (array_merge($this->logs->findSelectedTaskIds($id), $input->selectedTaskIds) as $taskId) {
                $idInt = Cast::int($taskId);
                if ($idInt > 0) {
                    $mergedIds[$idInt] = $idInt;
                }
            }

            return Response::html(
                $this->renderer->render(
                    'cleaning/form',
                    [
                        'log' => array_merge($log, $this->inputToView($input)),
                        'selectedTaskIds' => $input->selectedTaskIds,
                        'ambulances' => $this->ambulances->findActiveOrId(Cast::int($log['ambulance_id'] ?? 0)),
                        'checklist' => $this->logs->getChecklistIncludingTaskIds(array_values($mergedIds)),
                        'defaultDate' => $input->workDate,
                        'errors' => $errors,
                    ],
                    currentUser: $user,
                    pageTitle: 'Edycja karty sprzątania #' . $id,
                ),
                422
            );
        }

        $this->session->flashSuccess('Zaktualizowano kartę sprzątania i zapisano historię zmian.');
        return Response::redirect($this->url->to('/cleaning'));
    }

    public function audit(Request $request, AuthenticatedUser $user, int $id): Response
    {
        $log = $this->logs->findById($id);
        if ($log === null) {
            return $this->errorRenderer->render(404, 'Nie znaleziono karty sprzątania.', $user);
        }
        if (!$user->isAdmin() && Cast::int($log['user_id'] ?? 0) !== $user->id) {
            return $this->errorRenderer->render(403, 'Brak dostępu do historii tej karty.', $user);
        }

        return Response::html(
            $this->renderer->render(
                'cleaning/audit',
                ['log' => $log, 'audits' => $this->logs->findAudits($id)],
                currentUser: $user,
                pageTitle: 'Historia zmian karty #' . $id,
            )
        );
    }

    private function extractInput(Request $request): CleaningLogInput
    {
        return new CleaningLogInput(
            ambulanceId: $request->bodyInt('ambulance_id'),
            workDate: $request->bodyString('work_date'),
            startedAt: $request->bodyString('started_at'),
            endedAt: $request->bodyString('ended_at'),
            endsNextDay: $request->bodyBool('ends_next_day'),
            selectedTaskIds: $request->bodyIntList('tasks'),
            notes: $request->bodyString('notes'),
        );
    }

    private function inputToView(CleaningLogInput $input): array
    {
        return [
            'ambulance_id' => $input->ambulanceId,
            'work_date' => $input->workDate,
            'started_at' => $input->startedAt,
            'ended_at' => $input->endedAt,
            'ends_next_day' => $input->endsNextDay ? 1 : 0,
            'notes' => $input->notes,
        ];
    }

    private function canModify(AuthenticatedUser $user, array $log): bool
    {
        return $user->isAdmin() || Cast::int($log['user_id'] ?? 0) === $user->id;
    }
}
