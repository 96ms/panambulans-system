<?php

declare(strict_types=1);

namespace App\App;

use App\Shared\Http\Request;
use App\Shared\Http\Response;
use FastRoute\Dispatcher;
use Throwable;

final readonly class Application
{
    public function __construct(private AppContext $ctx) {}

    public function handle(Request $request): Response
    {
        $response = $this->dispatch($request);
        return $this->ctx->securityHeaders->apply($request, $response);
    }

    private function dispatch(Request $request): Response
    {
        try {
            $httpsRedirect = $this->ctx->httpsEnforcer->enforce($request);
            if ($httpsRedirect instanceof \App\Shared\Http\Response) {
                return $httpsRedirect;
            }

            $clientIp = $this->ctx->ipResolver->resolve($request);
            $allowedGlobal = $this->ctx->rateLimiter->hit(
                'global_ip',
                $clientIp,
                $this->ctx->config->rateLimitGlobalMaxRequests,
                $this->ctx->config->rateLimitGlobalWindowSeconds
            );

            $this->ctx->session->start($request);
            $currentUser = $this->ctx->authGuard->resolveCurrentUser();

            if (!$allowedGlobal) {
                return $this->ctx->errorRenderer->render(
                    429,
                    'przekroczles max limit requestow, poczekaj chwile',
                    $currentUser
                );
            }

            if (in_array($request->method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                $submittedCsrf = $request->bodyString('_csrf');
                if (!$this->ctx->csrf->verify($submittedCsrf)) {
                    return $this->ctx->errorRenderer->render(
                        403,
                        'nieprawidlowy token csrf',
                        $currentUser
                    );
                }
            }

            $dispatcher = RouterFactory::createDispatcher($this->ctx);
            $routeInfo = $dispatcher->dispatch($request->method, $request->path);

            if ($routeInfo[0] === Dispatcher::NOT_FOUND) {
                return $this->ctx->errorRenderer->render(404, 'Żądana strona nie istnieje.', $currentUser);
            }

            if ($routeInfo[0] === Dispatcher::METHOD_NOT_ALLOWED) {
                return $this->ctx->errorRenderer->render(405, 'Niedozwolona metoda żądania.', $currentUser);
            }

            $definition = $routeInfo[1];
            if (!$definition instanceof RouteDefinition) {
                return $this->ctx->errorRenderer->render(500, 'Błąd konfiguracji routingu.', $currentUser);
            }

            if ($definition->requiresAuth) {
                if (!$currentUser instanceof \App\Shared\Auth\AuthenticatedUser) {
                    return Response::redirect($this->ctx->url->to('/login'));
                }

                if ($currentUser->mustChangePassword && !in_array($request->path, ['/account/password', '/logout'], true)) {
                    $this->ctx->session->flashError('Przed dalszą pracą musisz zmienić hasło tymczasowe.');
                    return Response::redirect($this->ctx->url->to('/account/password'));
                }

                if (!$currentUser->hasRole(...$definition->allowedRoles)) {
                    return $this->ctx->errorRenderer->render(403, 'Nie masz uprawnień do wykonania tej operacji.', $currentUser);
                }
            }

            $vars = is_array($routeInfo[2] ?? null) ? $routeInfo[2] : [];
            $handler = $definition->handler;
            $response = $handler($request, $currentUser, $vars);
            return $response instanceof Response
                ? $response
                : $this->ctx->errorRenderer->render(500, 'Nieprawidłowa odpowiedź.', $currentUser);
        } catch (Throwable $exception) {
            $this->logException($exception);
            return $this->ctx->errorRenderer->render(
                500,
                $this->ctx->config->debug
                    ? $exception->getMessage()
                    : 'Wystąpił nieoczekiwany błąd wewnętrzny serwera.'
            );
        }
    }

    private function logException(Throwable $exception): void
    {
        if (!is_dir($this->ctx->config->logsPath)) {
            @mkdir($this->ctx->config->logsPath, 0o750, true);
        }
        $line = sprintf(
            "[%s] %s: %s in %s:%d\n",
            date('Y-m-d H:i:s'),
            $exception::class,
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine()
        );
        @file_put_contents($this->ctx->config->logsPath . '/' . $this->ctx->config->logFile, $line, FILE_APPEND | LOCK_EX);
    }
}
