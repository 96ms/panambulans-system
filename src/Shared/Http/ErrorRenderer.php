<?php

declare(strict_types=1);

namespace App\Shared\Http;

use App\Shared\Auth\AuthenticatedUser;

final readonly class ErrorRenderer
{
    public function __construct(private TemplateRenderer $renderer) {}

    public function render(int $statusCode, string $message, ?AuthenticatedUser $currentUser = null): Response
    {
        $title = match ($statusCode) {
            403 => '403: Brak dostępu',
            404 => '404: Strona nie została znaleziona',
            405 => '405: Niedozwolona metoda żądania',
            422 => '422: Nieprawidłowe dane żądania',
            429 => '429: Zbyt wiele żądań',
            default => '500: Błąd serwera',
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
