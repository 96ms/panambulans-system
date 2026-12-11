<?php

declare(strict_types=1);

namespace App\Shared\Security;

use RuntimeException;

final readonly class FileRateLimiter
{
    public function __construct(private string $storageDirectory)
    {
        if (!is_dir($this->storageDirectory) && !mkdir($this->storageDirectory, 0o750, true) && !is_dir($this->storageDirectory)) {
            throw new RuntimeException('Cannot initialize rate limiter dir sir :/');
        }
    }

    public function hit(string $bucket, string $key, int $maxAttempts, int $windowSeconds): bool
    {
        $path = $this->filePath($bucket, $key);
        $now = time();

        $handle = fopen($path, 'c+');
        if ($handle === false) {
            throw new RuntimeException('Cannot open rate limit file');
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('Cnnot acquire rate limit lock');
            }

            $timestamps = $this->readTimestamps($handle, $now - $windowSeconds);
            if (count($timestamps) >= $maxAttempts) {
                $this->writeTimestamps($handle, $timestamps);
                return false;
            }

            $timestamps[] = $now;
            $this->writeTimestamps($handle, $timestamps);
            return true;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public function tooManyAttempts(string $bucket, string $key, int $maxAttempts, int $windowSeconds): bool
    {
        $path = $this->filePath($bucket, $key);
        if (!is_file($path)) {
            return false;
        }

        $now = time();
        $handle = fopen($path, 'c+');
        if ($handle === false) {
            return false;
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                return false;
            }

            $timestamps = $this->readTimestamps($handle, $now - $windowSeconds);
            $this->writeTimestamps($handle, $timestamps);
            return count($timestamps) >= $maxAttempts;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public function clear(string $bucket, string $key): void
    {
        $path = $this->filePath($bucket, $key);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private function filePath(string $bucket, string $key): string
    {
        $hash = hash('sha256', $bucket . ':' . $key);
        return rtrim($this->storageDirectory, '/') . '/' . $hash . '.json';
    }

    private function readTimestamps(mixed $handle, int $cutoff): array
    {
        if (!is_resource($handle)) {
            return [];
        }

        rewind($handle);
        $raw = stream_get_contents($handle);
        if (!is_string($raw) || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        $filtered = [];
        foreach ($decoded as $item) {
            if (is_int($item) && $item > $cutoff) {
                $filtered[] = $item;
            }
        }

        return $filtered;
    }

    private function writeTimestamps(mixed $handle, array $timestamps): void
    {
        if (!is_resource($handle)) {
            return;
        }

        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, (string) json_encode(array_values($timestamps)));
        fflush($handle);
    }
}
