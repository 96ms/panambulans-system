<?php

declare(strict_types=1);

namespace App\Shared\Http;

use App\Shared\Auth\AuthenticatedUser;

final readonly class ErrorRenderer
{
    public function __construct(private TemplateRenderer $renderer)
    {
    }

    public function render(int $statusCode, string $message, ?AuthenticatedUser $currentUser = null): Response
    {
        $title = match ($statusCode) {
            403 => '403: Brak dostepu cuh',
            404 => '404: Nie ma takiej strony typie',
            429 => '429: Zbyt wiele requestow',
            default => '500: Blad serwera',
        };

        $html = $this->renderer->render(
            'errors/error',
            [
                'statusCode' => $statusCode,
                'title' => $title,
                'message' => $message,
            ],
            currentUser: $currentUser,
            pageTitle: $title,
        );

        return Response::html($html, $statusCode);
    }
}