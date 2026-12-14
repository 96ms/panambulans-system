<?php

declare(strict_types=1);

namespace App\Features\AdminUsers;

use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Auth\SessionManager;
use App\Shared\Config\UserRole;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Http\TemplateRenderer;
use App\Shared\Http\UrlGenerator;
use App\Shared\Value\Cast;

final readonly class AdminUserController
{
    public function __construct(
        private AdminUserRepository $repository,
        private AdminUserHandler $handler,
        private TemplateRenderer $renderer,
        private SessionManager $session,
        private UrlGenerator $url,
    ) {}

    public function index(Request $request, AuthenticatedUser $user): Response
    {
        $editId = $request->queryInt('edit', 0);
        $editUser = $editId > 0 ? $this->repository->findById($editId) : null;

        return Response::html(
            $this->renderer->render(
                'admin/users',
                [
                    'users' => $this->repository->findAll(),
                    'editUser' => $editUser,
                    'roles' => UserRole::cases(),
                    'errors' => [],
                ],
                currentUser: $user,
                flashSuccess: $this->session->pullFlashSuccess(),
                flashError: $this->session->pullFlashError(),
                pageTitle: 'Zarządzanie użytkownikami',
            )
        );
    }

    public function create(Request $request, AuthenticatedUser $user): Response
    {
        $errors = $this->handler->createUser(
            username: $request->bodyString('username'),
            email: $request->bodyString('email'),
            fullName: $request->bodyString('full_name'),
            roleRaw: $request->bodyString('role'),
            password: $request->bodyRawString('password'),
            mustChangePassword: $request->bodyBool('must_change_password'),
        );

        if ($errors !== []) {
            return Response::html(
                $this->renderer->render(
                    'admin/users',
                    [
                        'users' => $this->repository->findAll(),
                        'editUser' => null,
                        'roles' => UserRole::cases(),
                        'errors' => $errors,
                    ],
                    currentUser: $user,
                    pageTitle: 'Zarządzanie użytkownikami',
                ),
                422
            );
        }

        $this->session->flashSuccess('Utworzono konto użytkownika.');
        return Response::redirect($this->url->to('/admin/users'));
    }

    public function update(Request $request, AuthenticatedUser $user, int $id): Response
    {
        $errors = $this->handler->updateUser(
            actorUserId: $user->id,
            targetUserId: $id,
            username: $request->bodyString('username'),
            email: $request->bodyString('email'),
            fullName: $request->bodyString('full_name'),
            roleRaw: $request->bodyString('role'),
            isActive: $request->bodyBool('is_active'),
        );

        if ($errors !== []) {
            return Response::html(
                $this->renderer->render(
                    'admin/users',
                    [
                        'users' => $this->repository->findAll(),
                        'editUser' => $this->repository->findById($id),
                        'roles' => UserRole::cases(),
                        'errors' => $errors,
                    ],
                    currentUser: $user,
                    pageTitle: 'Zarządzanie użytkownikami',
                ),
                422
            );
        }

        $this->session->flashSuccess('Zaktualizowano dane użytkownika.');
        return Response::redirect($this->url->to('/admin/users'));
    }

    public function resetPassword(Request $request, AuthenticatedUser $user, int $id): Response
    {
        $errors = $this->handler->resetPassword($id, $request->bodyRawString('temporary_password'));
        if ($errors !== []) {
            $this->session->flashError(Cast::join($errors));
            return Response::redirect($this->url->to('/admin/users?edit=' . $id));
        }

        $this->session->flashSuccess('Ustawiono nowe hasło tymczasowe. Użytkownik zostanie wylogowany i poproszony o zmianę hasła.');
        return Response::redirect($this->url->to('/admin/users'));
    }
}
