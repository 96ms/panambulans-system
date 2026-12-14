<?php

declare(strict_types=1);

namespace App\Shared\Http;

use App\Shared\Config\AppConfig;

final readonly class ClientIpResolver
{
    private TrustedProxyMatcher $proxyMatcher;

    public function __construct(
        private AppConfig $config,
        ?TrustedProxyMatcher $proxyMatcher = null,
    ) {
        $this->proxyMatcher = $proxyMatcher ?? new TrustedProxyMatcher($config->trustedProxies);
    }

    public function resolve(Request $request): string
    {
        $remoteRaw = trim($request->serverString('REMOTE_ADDR'));
        $remoteAddr = filter_var($remoteRaw, FILTER_VALIDATE_IP) !== false ? $remoteRaw : '0.0.0.0';

        if (!$this->config->trustProxyHeaders || !$this->proxyMatcher->isTrusted($remoteAddr)) {
            return $remoteAddr;
        }

        $cfIp = trim($request->serverString('HTTP_CF_CONNECTING_IP'));
        if ($cfIp !== '' && filter_var($cfIp, FILTER_VALIDATE_IP) !== false) {
            return $cfIp;
        }

        $forwardedFor = $request->serverString('HTTP_X_FORWARDED_FOR');
        if ($forwardedFor !== '') {
            foreach (array_reverse(explode(',', $forwardedFor)) as $part) {
                $candidate = trim($part);
                if (filter_var($candidate, FILTER_VALIDATE_IP) !== false && !$this->proxyMatcher->isTrusted($candidate)) {
                    return $candidate;
                }
            }
        }

        return $remoteAddr;
    }
}
