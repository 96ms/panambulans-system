<?php

declare(strict_types=1);

namespace App\Features\Auth\ChangePassword;

use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Auth\SessionManager;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Http\TemplateRenderer;
use App\Shared\Http\UrlGenerator;

final readonly class ChangePasswordController
{
    public function __construct(
        private ChangePasswordHandler $handler,
        private TemplateRenderer $renderer,
        private SessionManager $session,
        private UrlGenerator $url,
    ) {}

    public function showForm(Request $request, AuthenticatedUser $user): Response
    {
        return Response::html(
            $this->renderer->render(
                'auth/password',
                ['errors' => []],
                currentUser: $user,
                flashSuccess: $this->session->pullFlashSuccess(),
                flashError: $this->session->pullFlashError(),
                pageTitle: 'Zmiana hasła',
            )
        );
    }

    public function submit(Request $request, AuthenticatedUser $user): Response
    {
        $input = new ChangePasswordInput(
            currentPassword: $request->bodyRawString('current_password'),
            newPassword: $request->bodyRawString('new_password'),
            confirmPassword: $request->bodyRawString('confirm_password'),
        );

        $errors = $this->handler->handle($user, $input);
        if ($errors !== []) {
            return Response::html(
                $this->renderer->render(
                    'auth/password',
                    ['errors' => $errors],
                    currentUser: $user,
                    pageTitle: 'Zmiana hasła',
                ),
                422
            );
        }

        $this->session->flashSuccess('Hasło zostało zmienione pomyślnie.');
        return Response::redirect($this->url->to('/'));
    }
}
