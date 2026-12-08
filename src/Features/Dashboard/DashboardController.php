<?php 

declare(strict_types=1);

namespace App\Features\Dashboard;

use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Auth\SessionManager;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Http\TemplateRenderer;

final readonly class DashboardController {
    public function __construct(
        private TemplateRenderer $renderer,
        private SessionManager $session,
    ) {

    }

    public function index(Request $request, AuthenticatedUser $user): Response {
        return Response::html(
            $this->renderer->render(
                'dashboard',
                ['user' => $user],
                currentUser: $user,
                flashSuccess: $this->session->pullFlashSuccess(),
                flashError: $this->session->pullFlashError(),
                pageTitle: 'Dashboard',
            )
        );
    }
}