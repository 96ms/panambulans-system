<?php

declare(strict_types=1);

namespace App\Shared\Http;

final readonly class TrustedProxyMatcher
{
    public function __construct(private array $trustedCidrs) {}

    public function isTrusted(string $ip): bool
    {
        $ipBin = inet_pton(trim($ip));
        if ($ipBin === false) {
            return false;
        }

        foreach ($this->trustedCidrs as $cidr) {
            if (is_string($cidr) && $this->matchesCidr($ipBin, $cidr)) {
                return true;
            }
        }

        return false;
    }

    private function matchesCidr(string $ipBin, string $cidr): bool
    {
        $parts = explode('/', trim($cidr), 2);
        $subnetBin = inet_pton(trim($parts[0]));
        if ($subnetBin === false || strlen($subnetBin) !== strlen($ipBin)) {
            return false;
        }

        $maxBits = strlen($ipBin) * 8;
        if (isset($parts[1])) {
            if (!ctype_digit($parts[1])) {
                return false;
            }
            $prefix = (int) $parts[1];
            if ($prefix < 0 || $prefix > $maxBits) {
                return false;
            }
        } else {
            $prefix = $maxBits;
        }

        $fullBytes = intdiv($prefix, 8);
        if ($fullBytes > 0 && substr($ipBin, 0, $fullBytes) !== substr($subnetBin, 0, $fullBytes)) {
            return false;
        }

        $remainderBits = $prefix % 8;
        if ($remainderBits === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $remainderBits)) & 0xFF;
        return (ord($ipBin[$fullBytes]) & $mask) === (ord($subnetBin[$fullBytes]) & $mask);
    }
}
