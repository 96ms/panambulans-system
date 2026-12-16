<?php

declare(strict_types=1);

namespace App\App;

use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\UserRole;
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
        if ($request->method === 'HEAD') {
            $response = $response->withoutBody();
        }
        return $this->ctx->securityHeaders->apply($request, $response);
    }

    private function dispatch(Request $request): Response
    {
        try {
            $httpsRedirect = $this->ctx->httpsEnforcer->enforce($request);
            if ($httpsRedirect instanceof Response) {
                return $httpsRedirect;
            }

            $clientIp = $this->ctx->ipResolver->resolve($request);
            $allowedGlobal = $this->ctx->rateLimiter->hit(
                'global_ip',
                $clientIp,
                $this->ctx->config->rateLimitGlobalMaxRequests,
                $this->ctx->config->rateLimitGlobalWindowSeconds
            );

            if (!$allowedGlobal) {
                return $this->ctx->errorRenderer->render(
                    429,
                    'Przekroczono maksymalny limit żądań. Odczekaj chwilę.'
                );
            }

            $this->ctx->session->start($request);
            $auth = $this->ctx->authGuard->resolve();
            $currentUser = $auth->user;

            $dispatcher = RouterFactory::createDispatcher($this->ctx);
            $dispatchMethod = $request->method === 'HEAD' ? 'GET' : $request->method;
            $routeInfo = $dispatcher->dispatch($dispatchMethod, $request->path);

            if ($routeInfo[0] === Dispatcher::NOT_FOUND) {
                return $this->ctx->errorRenderer->render(404, 'Żądana strona nie istnieje.', $currentUser);
            }

            if ($routeInfo[0] === Dispatcher::METHOD_NOT_ALLOWED) {
                $allowedMethods = [];
                if (is_array($routeInfo[1] ?? null)) {
                    foreach ($routeInfo[1] as $method) {
                        if (is_string($method)) {
                            $allowedMethods[] = $method;
                        }
                    }
                }
                if (in_array('GET', $allowedMethods, true) && !in_array('HEAD', $allowedMethods, true)) {
                    $allowedMethods[] = 'HEAD';
                }
                $response = $this->ctx->errorRenderer->render(405, 'Niedozwolona metoda żądania.', $currentUser);
                return $allowedMethods !== []
                    ? $response->withHeaders(['Allow' => implode(', ', $allowedMethods)])
                    : $response;
            }

            $definition = $routeInfo[1] ?? null;
            if (!$definition instanceof RouteDefinition) {
                return $this->ctx->errorRenderer->render(500, 'Błąd konfiguracji routingu.', $currentUser);
            }

            $isMutatingMethod = in_array($request->method, ['POST', 'PUT', 'PATCH', 'DELETE'], true);

            if ($definition->requiresAuth) {
                if (!$currentUser instanceof AuthenticatedUser) {
                    if ($auth->sessionExpired) {
                        $this->ctx->session->flashError('Sesja wygasła. Zaloguj się ponownie.');
                    }
                    return Response::redirect($this->ctx->url->to('/login'));
                }

                if ($isMutatingMethod && !$this->ctx->csrf->verify($request->bodyRawString('_csrf'))) {
                    return $this->ctx->errorRenderer->render(
                        403,
                        'Nieprawidłowy lub wygasły token bezpieczeństwa CSRF.',
                        $currentUser
                    );
                }

                if ($currentUser->mustChangePassword && !in_array($request->path, ['/account/password', '/logout'], true)) {
                    $this->ctx->session->flashError('Przed dalszą pracą musisz zmienić hasło tymczasowe.');
                    return Response::redirect($this->ctx->url->to('/account/password'));
                }

                $hasAllowedRole = false;
                foreach ($definition->allowedRoles as $role) {
                    if ($role instanceof UserRole && $currentUser->hasRole($role)) {
                        $hasAllowedRole = true;
                        break;
                    }
                }
                if (!$hasAllowedRole) {
                    return $this->ctx->errorRenderer->render(403, 'Nie masz uprawnień do wykonania tej operacji.', $currentUser);
                }

                $vars = is_array($routeInfo[2] ?? null) ? $routeInfo[2] : [];
                $handler = $definition->handler;
                $response = $handler($request, $currentUser, $vars);
                return $response instanceof Response
                    ? $response
                    : $this->ctx->errorRenderer->render(500, 'Nieprawidłowa odpowiedź.', $currentUser);
            }

            if ($isMutatingMethod && !$this->ctx->csrf->verify($request->bodyRawString('_csrf'))) {
                return $this->ctx->errorRenderer->render(
                    403,
                    'Nieprawidłowy lub wygasły token bezpieczeństwa CSRF.',
                    $currentUser
                );
            }

            $vars = is_array($routeInfo[2] ?? null) ? $routeInfo[2] : [];
            $handler = $definition->handler;
            $response = $handler($request, $vars);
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
