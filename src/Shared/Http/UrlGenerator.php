<?php

declare(strict_types=1);

namespace App\Shared\Http;

final readonly class UrlGenerator
{
    public function __construct(private string $basePath)
    {
    }

    public function to(string $path): string
    {
        $normalized = '/' . ltrim($path, '/');
        if ($this->basePath === '') {
            return $normalized;
        }

        return $this->basePath . $normalized;
    }
}