<?php

declare(strict_types=1);

namespace App\Shared\Http;

use App\Shared\Config\AppConfig;

final readonly class SecurityHeadersMiddleware
{
    public function __construct(
        private AppConfig $config,
        private HttpsEnforcer $httpsEnforcer,
    ) {
    }

    public function apply(Request $request, Response $response): Response
    {
        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'no-referrer',
            'Content-Security-Policy' => $this->config->cspPolicy,
            'Permissions-Policy' => 'geolocation=(), microphone=(), camera=()',
        ];

        if ($this->httpsEnforcer->isSecureRequest($request) && $this->config->hstsMaxAge > 0) {
            $headers['Strict-Transport-Security'] = sprintf('max-age=%d; includeSubDomains', $this->config->hstsMaxAge);
        }

        return $response->withHeaders($headers);
    }
}