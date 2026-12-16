<?php

declare(strict_types=1);

namespace Tests\Security;

use App\App\AppContext;
use App\App\Application;
use App\Features\Auth\Login\LoginHandler;
use App\Features\Auth\Login\LoginInput;
use App\Features\Auth\Login\LoginUserRepositoryInterface;
use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\AppConfig;
use App\Shared\Config\UserRole;
use App\Shared\Http\Request;
use App\Shared\Http\TemplateRenderer;
use App\Shared\Http\UrlGenerator;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Tests\TestConfigFactory;

final class LoginAndSessionLifecycleTest extends TestCase
{
    public function testRequestBasePathRespectsSegmentBoundary(): void
    {
        $origMethod = $_SERVER['REQUEST_METHOD'] ?? null;
        $origUri = $_SERVER['REQUEST_URI'] ?? null;

        try {
            $_SERVER['REQUEST_METHOD'] = 'GET';
            $_SERVER['REQUEST_URI'] = '/apple';
            $otherPath = Request::fromGlobals('/app');
            self::assertSame('/apple', $otherPath->path);

            $_SERVER['REQUEST_URI'] = '/app/issues';
            $nestedPath = Request::fromGlobals('/app');
            self::assertSame('/issues', $nestedPath->path);
        } finally {
            if ($origMethod === null) {
                unset($_SERVER['REQUEST_METHOD']);
            } else {
                $_SERVER['REQUEST_METHOD'] = $origMethod;
            }
            if ($origUri === null) {
                unset($_SERVER['REQUEST_URI']);
            } else {
                $_SERVER['REQUEST_URI'] = $origUri;
            }
        }
    }

    public function testTemplateRendererPropagatesCurrentUserToChildTemplates(): void
    {
        $_SESSION = [];
        $config = TestConfigFactory::create(['app' => ['require_https' => false]]);
        $ctx = new AppContext($config);
        $renderer = new TemplateRenderer($config, new UrlGenerator(''), $ctx->csrf);
        $admin = new AuthenticatedUser(1, 'adm', 'adm@local.test', 'Admin Testowy', UserRole::Admin, false, 1);

        $html = $renderer->render('reports/index', [], currentUser: $admin, pageTitle: 'Raporty');

        self::assertStringContainsString('/reports/cleaning', $html);
        self::assertStringContainsString('Zalogowano jako:', $html);
    }

    public function testGlobalRateLimitReturns429WithoutOpeningDatabase(): void
    {
        $rlDir = sys_get_temp_dir() . '/app_rl_' . bin2hex(random_bytes(4));
        $config = $this->createConfigWithTempRateLimit($rlDir);
        $ctx = new AppContext($config);

        for ($i = 0; $i < 10; $i++) {
            $ctx->rateLimiter->hit('global_ip', '203.0.113.55', 10, 60);
        }

        $app = new Application($ctx);
        $response = $app->handle(new Request('GET', '/login', [], [], ['REMOTE_ADDR' => '203.0.113.55'], []));

        self::assertSame(429, $response->statusCode);
        $ctx->rateLimiter->clear('global_ip', '203.0.113.55');
        @rmdir($rlDir);
    }

    #[RunInSeparateProcess]
    public function testExpiredSessionOnProtectedPostRedirectsToLoginInsteadOfCsrf403(): void
    {
        $rlDir = sys_get_temp_dir() . '/app_rl_' . bin2hex(random_bytes(4));
        $config = $this->createConfigWithTempRateLimit($rlDir);
        $ctx = new AppContext($config);
        $app = new Application($ctx);

        $postRequest = new Request('POST', '/issues', [], ['_csrf' => 'expired_or_missing'], ['REMOTE_ADDR' => '192.0.2.90'], []);
        $ctx->session->start($postRequest);
        $_SESSION['_auth_user_id'] = 1;
        $_SESSION['_auth_session_version'] = 1;
        $_SESSION['_auth_last_activity'] = time() - 7200;

        $response = $app->handle($postRequest);

        self::assertSame(302, $response->statusCode);
        self::assertSame('/login', $response->headers['Location'] ?? null);
        self::assertSame('Sesja wygasła. Zaloguj się ponownie.', $ctx->session->pullFlashError());

        $ctx->rateLimiter->clear('global_ip', '192.0.2.90');
        @rmdir($rlDir);
    }

    #[RunInSeparateProcess]
    public function testInvalidCsrfOnPublicLoginPostReturns403(): void
    {
        $rlDir = sys_get_temp_dir() . '/app_rl_' . bin2hex(random_bytes(4));
        $config = $this->createConfigWithTempRateLimit($rlDir);
        $ctx = new AppContext($config);
        $app = new Application($ctx);

        $response = $app->handle(new Request('POST', '/login', [], ['_csrf' => 'invalid_token'], ['REMOTE_ADDR' => '192.0.2.92'], []));

        self::assertSame(403, $response->statusCode);

        $ctx->rateLimiter->clear('global_ip', '192.0.2.92');
        @rmdir($rlDir);
    }

    #[RunInSeparateProcess]
    public function testLoginHandlerHandlesUnknownInactiveAndActiveAccountsSafely(): void
    {
        $rlDir = sys_get_temp_dir() . '/app_rl_' . bin2hex(random_bytes(4));
        $config = $this->createConfigWithTempRateLimit($rlDir);
        $ctx = new AppContext($config);
        $validHash = $ctx->passwordHasher->hash('bardzo bezpieczne haslo testowe 123');

        $repo = new class ($validHash) implements LoginUserRepositoryInterface {
            public string $updatedHash = '';

            public function __construct(private string $validHash) {}

            public function findByIdentifier(string $identifier): ?array
            {
                return match (mb_strtolower($identifier, 'UTF-8')) {
                    'jan.test', 'jan@local.test' => [
                        'id' => 1,
                        'username' => 'jan.test',
                        'email' => 'jan@local.test',
                        'full_name' => 'Jan Test',
                        'password_hash' => $this->validHash,
                        'role' => 'admin',
                        'is_active' => 1,
                        'must_change_password' => 0,
                        'session_version' => 1,
                    ],
                    'nieaktywny' => [
                        'id' => 2,
                        'username' => 'nieaktywny',
                        'email' => 'nieaktywny@local.test',
                        'full_name' => 'Nieaktywny',
                        'password_hash' => $this->validHash,
                        'role' => 'cleaner',
                        'is_active' => 0,
                        'must_change_password' => 0,
                        'session_version' => 1,
                    ],
                    default => null,
                };
            }

            public function updatePasswordHash(int $userId, string $newHash): void
            {
                $this->updatedHash = $newHash;
            }
        };

        $ctx->session->start(new Request('POST', '/login', [], [], ['REMOTE_ADDR' => '192.0.2.91'], []));
        $handler = new LoginHandler(
            $config,
            $repo,
            $ctx->passwordHasher,
            $ctx->rateLimiter,
            $ctx->session,
            $ctx->csrf,
        );

        $unknown = $handler->handle(new LoginInput('nieistniejacy', 'losowe haslo 12345'), '192.0.2.91');
        self::assertFalse($unknown->success);
        self::assertFalse($unknown->rateLimited);

        $inactive = $handler->handle(new LoginInput('nieaktywny', 'bardzo bezpieczne haslo testowe 123'), '192.0.2.91');
        self::assertFalse($inactive->success);

        $ok = $handler->handle(new LoginInput('jan.test', 'bardzo bezpieczne haslo testowe 123'), '192.0.2.91');
        self::assertTrue($ok->success);
        self::assertSame(1, $ctx->session->userId());

        $ctx->rateLimiter->clear('login_ip', '192.0.2.91');
        $ctx->rateLimiter->clear('login_account', '192.0.2.91|nieistniejacy');
        $ctx->rateLimiter->clear('login_account', '192.0.2.91|nieaktywny');
        @rmdir($rlDir);
    }

    private function createConfigWithTempRateLimit(string $rlDir): AppConfig
    {
        $base = TestConfigFactory::create([
            'app' => ['require_https' => false],
            'db' => ['host' => 'nonexistent.invalid', 'port' => 65000],
        ]);

        return new AppConfig(
            rootPath: $base->rootPath,
            appName: $base->appName,
            env: $base->env,
            debug: $base->debug,
            appUrl: $base->appUrl,
            basePath: $base->basePath,
            timezone: $base->timezone,
            requireHttps: $base->requireHttps,
            trustProxyHeaders: $base->trustProxyHeaders,
            trustedProxies: $base->trustedProxies,
            paginationPerPage: $base->paginationPerPage,
            cleaningMaxDurationMinutes: $base->cleaningMaxDurationMinutes,
            templatesPath: $base->templatesPath,
            logsPath: $base->logsPath,
            logFile: $base->logFile,
            sessionsPath: $base->sessionsPath,
            rateLimitPath: $rlDir,
            dbHost: $base->dbHost,
            dbPort: $base->dbPort,
            dbDatabase: $base->dbDatabase,
            dbUsername: $base->dbUsername,
            dbPassword: $base->dbPassword,
            dbCharset: $base->dbCharset,
            sessionName: $base->sessionName,
            sessionIdleTimeoutSeconds: $base->sessionIdleTimeoutSeconds,
            passwordAlgo: $base->passwordAlgo,
            argon2MemoryCost: $base->argon2MemoryCost,
            argon2TimeCost: $base->argon2TimeCost,
            argon2Threads: $base->argon2Threads,
            bcryptCost: $base->bcryptCost,
            passwordMinLength: $base->passwordMinLength,
            passwordMaxBytesArgon2: $base->passwordMaxBytesArgon2,
            passwordMaxBytesBcrypt: $base->passwordMaxBytesBcrypt,
            passwordFragmentMinLength: $base->passwordFragmentMinLength,
            passwordPwnedMode: $base->passwordPwnedMode,
            hibpApiBaseUrl: $base->hibpApiBaseUrl,
            hibpUserAgent: $base->hibpUserAgent,
            hibpTimeoutSeconds: $base->hibpTimeoutSeconds,
            weakPasswords: $base->weakPasswords,
            hstsMaxAge: $base->hstsMaxAge,
            cspPolicy: $base->cspPolicy,
            rateLimitGlobalMaxRequests: 10,
            rateLimitGlobalWindowSeconds: 60,
            rateLimitLoginMaxAttempts: $base->rateLimitLoginMaxAttempts,
            rateLimitLoginWindowSeconds: $base->rateLimitLoginWindowSeconds,
            rateLimitLoginIpMaxAttempts: $base->rateLimitLoginIpMaxAttempts,
            rateLimitGcProbabilityPercent: 0,
            rateLimitFileTtlSeconds: $base->rateLimitFileTtlSeconds,
            usernameMinLength: $base->usernameMinLength,
            usernameMaxLength: $base->usernameMaxLength,
            fullNameMinLength: $base->fullNameMinLength,
            fullNameMaxLength: $base->fullNameMaxLength,
            emailMaxLength: $base->emailMaxLength,
            shortTextMaxLength: $base->shortTextMaxLength,
            longTextMaxLength: $base->longTextMaxLength,
            reportMinYear: $base->reportMinYear,
            reportMaxYear: $base->reportMaxYear,
            csvDelimiter: $base->csvDelimiter,
            csvEnclosure: $base->csvEnclosure,
            exportMaxCsvRows: $base->exportMaxCsvRows,
            exportMaxPdfRows: $base->exportMaxPdfRows,
            pdfFont: $base->pdfFont,
            pdfPaper: $base->pdfPaper,
            pdfOrientation: $base->pdfOrientation,
            issueReportDisclaimer: $base->issueReportDisclaimer,
            cleaningReportDisclaimer: $base->cleaningReportDisclaimer,
        );
    }
}
