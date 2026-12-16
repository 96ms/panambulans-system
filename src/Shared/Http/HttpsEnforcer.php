<?php

declare(strict_types=1);

namespace App\Shared\Http;

use App\Shared\Config\AppConfig;

final readonly class HttpsEnforcer
{
    private TrustedProxyMatcher $proxyMatcher;

    public function __construct(
        private AppConfig $config,
        ?TrustedProxyMatcher $proxyMatcher = null,
    ) {
        $this->proxyMatcher = $proxyMatcher ?? new TrustedProxyMatcher($config->trustedProxies);
    }

    public function isSecureRequest(Request $request): bool
    {
        $https = strtolower($request->serverString('HTTPS'));
        if ($https !== '' && $https !== 'off') {
            return true;
        }

        if ($request->serverString('SERVER_PORT') === '443') {
            return true;
        }

        if (strtolower($request->serverString('REQUEST_SCHEME')) === 'https') {
            return true;
        }

        $remoteAddr = trim($request->serverString('REMOTE_ADDR'));
        if (!$this->config->trustProxyHeaders || !$this->proxyMatcher->isTrusted($remoteAddr)) {
            return false;
        }

        if (strtolower($request->serverString('HTTP_X_FORWARDED_PROTO')) === 'https') {
            return true;
        }

        $cfVisitor = $request->serverString('HTTP_CF_VISITOR');
        if ($cfVisitor !== '') {
            $decoded = json_decode($cfVisitor, true);
            if (is_array($decoded) && (($decoded['scheme'] ?? '') === 'https')) {
                return true;
            }
        }

        return false;
    }

    public function enforce(Request $request): ?Response
    {
        if (!$this->config->requireHttps || $this->isSecureRequest($request)) {
            return null;
        }

        if ($request->method !== 'GET' && $request->method !== 'HEAD') {
            return Response::html('Wymagane jest szyfrowane połączenie HTTPS.', 403);
        }

        $rawUri = str_replace(["\r", "\n", "\0"], '', $request->serverString('REQUEST_URI'));
        $parsedPath = parse_url($rawUri, PHP_URL_PATH);
        $parsedQuery = parse_url($rawUri, PHP_URL_QUERY);
        $path = is_string($parsedPath) && $parsedPath !== '' ? '/' . ltrim($parsedPath, '/') : '/';
        $pathAndQuery = is_string($parsedQuery) && $parsedQuery !== '' ? $path . '?' . $parsedQuery : $path;

        $parsed = parse_url($this->config->appUrl);
        $host = is_array($parsed) && isset($parsed['host']) ? $parsed['host'] : '';
        $port = is_array($parsed) && isset($parsed['port']) ? ':' . $parsed['port'] : '';

        return Response::redirect('https://' . $host . $port . $pathAndQuery, 308);
    }
}
