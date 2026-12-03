<?php

declare(strict_types=1);

namespace App\Shared\Http;

use App\Shared\Config\AppConfig;

final readonly class ClientIpResolver
{
    public function __construct(private AppConfig $config)
    {
    }

    public function resolve(Request $request): string
    {
        if ($this->config->trustProxyHeaders) {
            $cfIp = trim($request->serverString('HTTP_CF_CONNECTING_IP'));
            if ($cfIp !== '' && filter_var($cfIp, FILTER_VALIDATE_IP) !== false) {
                return $cfIp;
            }

            $forwardedFor = $request->serverString('HTTP_X_FORWARDED_FOR');
            if ($forwardedFor !== '') {
                $parts = explode(',', $forwardedFor);
                $candidate = trim($parts[0]);
                if (filter_var($candidate, FILTER_VALIDATE_IP) !== false) {
                    return $candidate;
                }
            }
        }

        $remoteAddr = trim($request->serverString('REMOTE_ADDR'));
        if (filter_var($remoteAddr, FILTER_VALIDATE_IP) !== false) {
            return $remoteAddr;
        }

        return '0.0.0.0';
    }
}