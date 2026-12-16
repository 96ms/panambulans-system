<?php

declare(strict_types=1);

namespace App\Shared\Http;

use App\Shared\Value\Cast;

final readonly class Response
{
    public function __construct(
        public int $statusCode,
        public string $body,
        public array $headers = [],
    ) {}

    public static function html(string $html, int $statusCode = 200, array $headers = []): self
    {
        return new self(
            statusCode: $statusCode,
            body: $html,
            headers: array_merge(['Content-Type' => 'text/html; charset=UTF-8'], $headers),
        );
    }

    public static function redirect(string $location, int $statusCode = 302): self
    {
        $safeLocation = str_replace(["\r", "\n", "\0"], '', $location);

        return new self(
            statusCode: $statusCode,
            body: '',
            headers: ['Location' => $safeLocation],
        );
    }

    public static function download(string $content, string $contentType, string $filename): self
    {
        $safeFilename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) ?? 'export';
        return new self(
            statusCode: 200,
            body: $content,
            headers: [
                'Content-Type' => $contentType,
                'Content-Disposition' => sprintf('attachment; filename="%s"', $safeFilename),
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ],
        );
    }

    public function withHeaders(array $extraHeaders): self
    {
        return new self(
            statusCode: $this->statusCode,
            body: $this->body,
            headers: array_merge($this->headers, $extraHeaders),
        );
    }

    public function withoutBody(): self
    {
        return new self(
            statusCode: $this->statusCode,
            body: '',
            headers: $this->headers,
        );
    }

    public function send(): void
    {
        http_response_code($this->statusCode);
        foreach ($this->headers as $name => $value) {
            $safeName = str_replace(["\r", "\n", "\0", ':'], '', (string) $name);
            $safeValue = str_replace(["\r", "\n", "\0"], '', Cast::string($value));
            header(sprintf('%s: %s', $safeName, $safeValue), true);
        }
        echo $this->body;
    }
}
