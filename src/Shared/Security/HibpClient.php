<?php

declare(strict_types=1);

namespace App\Shared\Security;

use App\Shared\Config\AppConfig;

final readonly class HibpClient
{
    public function __construct(private AppConfig $config) {}

    public function isCompromised(string $password): ?bool
    {
        $sha1 = strtoupper(sha1($password));
        $prefix = substr($sha1, 0, 5);
        $suffix = substr($sha1, 5);

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => $this->config->hibpTimeoutSeconds,
                'header' => sprintf("User-Agent: %s\r\nAdd-Padding: true\r\n", $this->config->hibpUserAgent),
                'ignore_errors' => true,
            ],
        ]);

        $response = @file_get_contents($this->config->hibpApiBaseUrl . $prefix, false, $context);
        if (!is_string($response) || $response === '') {
            return null;
        }

        $lines = preg_split('/\r\n|\r|\n/', $response);
        if (!is_array($lines)) {
            return null;
        }

        foreach ($lines as $line) {
            $parts = explode(':', trim($line), 2);
            if (count($parts) === 2 && hash_equals(strtoupper($parts[0]), $suffix)) {
                return ((int) $parts[1]) > 0;
            }
        }

        return false;
    }
}
