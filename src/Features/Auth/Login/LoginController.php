<?php

declare(strict_types=1);

namespace App\Features\Auth\Login;

use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Auth\AuthGuard;
use App\Shared\Auth\SessionManager;
use App\Shared\Http\ClientIpResolver;
use App\Shared\Http\ErrorRenderer;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Http\TemplateRenderer;
use App\Shared\Http\UrlGenerator;

final readonly class LoginController
{
    public function __construct(
        private AuthGuard $authGuard,
        private LoginHandler $handler,
        private TemplateRenderer $renderer,
        private ErrorRenderer $errorRenderer,
        private SessionManager $session,
        private UrlGenerator $url,
        private ClientIpResolver $ipResolver,
    ) {}

    public function showForm(): Response
    {
        if ($this->authGuard->resolveCurrentUser() instanceof AuthenticatedUser) {
            return Response::redirect($this->url->to('/'));
        }
        return Response::html(
            $this->renderer->render(
                'auth/login',
                ['identifier' => '', 'error' => null],
                flashSuccess: $this->session->pullFlashSuccess(),
                flashError: $this->session->pullFlashError(),
                pageTitle: 'Logowanie',
            )
        );
    }

    public function submit(Request $request): Response
    {
        if ($this->authGuard->resolveCurrentUser() instanceof AuthenticatedUser) {
            return Response::redirect($this->url->to('/'));
        }

        $input = new LoginInput(
            identifier: $request->bodyString('identifier'),
            password: $request->bodyRawString('password'),
        );

        $result = $this->handler->handle($input, $this->ipResolver->resolve($request));
        if ($result->rateLimited) {
            return $this->errorRenderer->render(429, $result->errorMessage ?? 'Zbyt wiele prób logowania. Odczekaj chwilę przed kolejną próbą.');
        }

        if (!$result->success) {
            return Response::html(
                $this->renderer->render(
                    'auth/login',
                    ['identifier' => $input->identifier, 'error' => $result->errorMessage],
                    pageTitle: 'Logowanie',
                ),
                401
            );
        }

        if ($result->mustChangePassword) {
            $this->session->flashError('Wymagana jest zmiana hasła tymczasowego.');
            return Response::redirect($this->url->to('/account/password'));
        }

        return Response::redirect($this->url->to('/'));
    }
}
