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
                'ignore_errors' => false,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $response = @file_get_contents($this->config->hibpApiBaseUrl . $prefix, false, $context);
        if (!is_string($response) || $response === '') {
            return null;
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($response));
        if (!is_array($lines) || $lines === []) {
            return null;
        }

        $hasValidEntry = false;
        foreach ($lines as $line) {
            $trimmedLine = trim($line);
            if ($trimmedLine === '') {
                continue;
            }
            if (preg_match('/^([0-9A-Fa-f]{35}):(\d+)$/', $trimmedLine, $matches) !== 1) {
                return null;
            }
            $hasValidEntry = true;
            if (hash_equals(strtoupper($matches[1]), $suffix)) {
                return ((int) $matches[2]) > 0;
            }
        }

        return $hasValidEntry ? false : null;
    }
}
