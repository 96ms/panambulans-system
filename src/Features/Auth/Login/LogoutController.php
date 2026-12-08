<?php

declare(strict_types=1);

namespace App\Features\Auth\Logout;

use App\Shared\Auth\SessionManager;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Http\UrlGenerator;

final readonly class LogoutController {
    public function __construct(
        private SessionManager $session,
        private UrlGenerator $url,
    ) {

    }

    public function handle(Request $request): Response {
        $this->session->logout();
        return Response::redirect($this->url->to('/login'));
    }
}