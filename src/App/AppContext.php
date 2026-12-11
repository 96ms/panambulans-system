<?php

declare(strict_types=1);

namespace App\App;

use App\Shared\Auth\AuthGuard;
use App\Shared\Auth\AuthUserProvider;
use App\Shared\Auth\SessionManager;
use App\Shared\Config\AppConfig;
use App\Shared\Database\ConnectionFactory;
use App\Shared\Http\ClientIpResolver;
use App\Shared\Http\ErrorRenderer;
use App\Shared\Http\HttpsEnforcer;
use App\Shared\Http\SecurityHeadersMiddleware;
use App\Shared\Http\TemplateRenderer;
use App\Shared\Http\UrlGenerator;
use App\Shared\Security\CsrfTokenManager;
use App\Shared\Security\FileRateLimiter;
use App\Shared\Security\HibpClient;
use App\Shared\Security\PasswordHasher;
use App\Shared\Security\PasswordPolicyValidator;
use PDO;

final readonly class AppContext
{
    public PDO $pdo;
    public HttpsEnforcer $httpsEnforcer;
    public ClientIpResolver $ipResolver;
    public SecurityHeadersMiddleware $securityHeaders;
    public SessionManager $session;
    public CsrfTokenManager $csrf;
    public FileRateLimiter $rateLimiter;
    public UrlGenerator $url;
    public TemplateRenderer $renderer;
    public ErrorRenderer $errorRenderer;
    public AuthGuard $authGuard;
    public PasswordHasher $passwordHasher;
    public PasswordPolicyValidator $passwordPolicy;

    public function __construct(public AppConfig $config)
    {
        $this->pdo = (new ConnectionFactory($config))->create();
        $this->httpsEnforcer = new HttpsEnforcer($config);
        $this->ipResolver = new ClientIpResolver($config);
        $this->securityHeaders = new SecurityHeadersMiddleware($config, $this->httpsEnforcer);
        $this->session = new SessionManager($config, $this->httpsEnforcer);
        $this->csrf = new CsrfTokenManager($this->session);
        $this->rateLimiter = new FileRateLimiter($config->rateLimitPath);
        $this->url = new UrlGenerator($config->basePath);
        $this->renderer = new TemplateRenderer($config, $this->url, $this->csrf);
        $this->errorRenderer = new ErrorRenderer($this->renderer);
        $this->authGuard = new AuthGuard($this->session, new AuthUserProvider($this->pdo));
        $this->passwordHasher = new PasswordHasher($config);
        $this->passwordPolicy = new PasswordPolicyValidator($config, new HibpClient($config));
    }
}
