<?php

declare(strict_types=1);

namespace App\Shared\Http;

final readonly class Request
{
    public function __construct(
        public string $method,
        public string $path,
        public array $query,
        public array $body,
        public array $server,
        public array $cookies,
    ) {
    }

    public static function fromGlobals(string $basePath): self
    {
        $method = strtoupper(self::scalarString($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $rawUri = self::scalarString($_SERVER['REQUEST_URI'] ?? '/');
        $uriPath = parse_url($rawUri, PHP_URL_PATH);
        $path = is_string($uriPath) ? $uriPath : '/';

        if ($basePath !== '' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath));
            if ($path === '' || $path === false) {
                $path = '/';
            }
        }

        $path = '/' . ltrim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return new self(
            method: $method,
            path: $path,
            query: $_GET,
            body: $_POST,
            server: $_SERVER,
            cookies: $_COOKIE,
        );
    }

    public function queryString(string $key, string $default = ''): string
    {
        $val = $this->query[$key] ?? $default;
        return is_scalar($val) ? trim((string) $val) : $default;
    }

    public function queryInt(string $key, int $default = 0): int
    {
        $val = $this->query[$key] ?? null;
        return is_scalar($val) && is_numeric((string) $val) ? (int) $val : $default;
    }

    public function queryIntList(string $key): array
    {
        $raw = $this->query[$key] ?? [];
        if (!is_array($raw)) {
            return [];
        }

        $result = [];
        foreach ($raw as $item) {
            if (is_scalar($item) && ctype_digit((string) $item)) {
                $id = (int) $item;
                if ($id > 0) {
                    $result[] = $id;
                }
            }
        }

        return array_values(array_unique($result));
    }

    public function bodyString(string $key, string $default = ''): string
    {
        $val = $this->body[$key] ?? $default;
        return is_scalar($val) ? trim((string) $val) : $default;
    }

    public function bodyRawString(string $key, string $default = ''): string
    {
        $val = $this->body[$key] ?? $default;
        return is_scalar($val) ? (string) $val : $default;
    }

    public function bodyInt(string $key, int $default = 0): int
    {
        $val = $this->body[$key] ?? null;
        return is_scalar($val) && is_numeric((string) $val) ? (int) $val : $default;
    }

    public function bodyBool(string $key): bool
    {
        $val = $this->body[$key] ?? null;
        return $val === '1' || $val === 'on' || $val === 'true' || $val === true;
    }

    public function bodyIntList(string $key): array
    {
        $raw = $this->body[$key] ?? [];
        if (!is_array($raw)) {
            return [];
        }

        $result = [];
        foreach ($raw as $item) {
            if (is_scalar($item) && ctype_digit((string) $item)) {
                $id = (int) $item;
                if ($id > 0) {
                    $result[] = $id;
                }
            }
        }

        return array_values(array_unique($result));
    }

    public function serverString(string $key): string
    {
        $val = $this->server[$key] ?? '';
        return is_scalar($val) ? (string) $val : '';
    }

    private static function scalarString(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}