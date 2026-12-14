<?php

declare(strict_types=1);

namespace Tests\Security;

use App\App\AppContext;
use App\App\Application;
use App\Features\Auth\Login\LoginHandler;
use App\Features\Auth\Login\LoginInput;
use App\Features\Auth\Login\LoginRepository;
use App\Shared\Database\ConnectionProvider;
use App\Shared\Http\Request;
use PDO;
use PHPUnit\Framework\TestCase;
use Tests\TestConfigFactory;

final class LoginAndSessionLifecycleTest extends TestCase
{
    public function testGlobalRateLimitReturns429WithoutOpeningDatabase(): void
    {
        $rlDir = sys_get_temp_dir() . '/app_rl_' . bin2hex(random_bytes(4));
        $config = TestConfigFactory::create([
            'app' => ['require_https' => false],
            'paths' => ['ratelimit' => $rlDir],
            'rate_limit' => ['global_max_requests' => 10, 'global_window_seconds' => 60],
            'db' => ['host' => 'nonexistent.invalid', 'port' => 65000],
        ]);
        $configWithLocalRl = new \App\Shared\Config\AppConfig(
            rootPath: $config->rootPath,
            appName: $config->appName,
            env: $config->env,
            debug: $config->debug,
            appUrl: $config->appUrl,
            basePath: $config->basePath,
            timezone: $config->timezone,
            requireHttps: $config->requireHttps,
            trustProxyHeaders: $config->trustProxyHeaders,
            trustedProxies: $config->trustedProxies,
            paginationPerPage: $config->paginationPerPage,
            cleaningMaxDurationMinutes: $config->cleaningMaxDurationMinutes,
            templatesPath: $config->templatesPath,
            logsPath: $config->logsPath,
            logFile: $config->logFile,
            sessionsPath: $config->sessionsPath,
            rateLimitPath: $rlDir,
            dbHost: $config->dbHost,
            dbPort: $config->dbPort,
            dbDatabase: $config->dbDatabase,
            dbUsername: $config->dbUsername,
            dbPassword: $config->dbPassword,
            dbCharset: $config->dbCharset,
            sessionName: $config->sessionName,
            sessionIdleTimeoutSeconds: $config->sessionIdleTimeoutSeconds,
            passwordAlgo: $config->passwordAlgo,
            argon2MemoryCost: $config->argon2MemoryCost,
            argon2TimeCost: $config->argon2TimeCost,
            argon2Threads: $config->argon2Threads,
            bcryptCost: $config->bcryptCost,
            passwordMinLength: $config->passwordMinLength,
            passwordMaxBytesArgon2: $config->passwordMaxBytesArgon2,
            passwordMaxBytesBcrypt: $config->passwordMaxBytesBcrypt,
            passwordFragmentMinLength: $config->passwordFragmentMinLength,
            passwordPwnedMode: $config->passwordPwnedMode,
            hibpApiBaseUrl: $config->hibpApiBaseUrl,
            hibpUserAgent: $config->hibpUserAgent,
            hibpTimeoutSeconds: $config->hibpTimeoutSeconds,
            weakPasswords: $config->weakPasswords,
            hstsMaxAge: $config->hstsMaxAge,
            cspPolicy: $config->cspPolicy,
            rateLimitGlobalMaxRequests: 10,
            rateLimitGlobalWindowSeconds: 60,
            rateLimitLoginMaxAttempts: $config->rateLimitLoginMaxAttempts,
            rateLimitLoginWindowSeconds: $config->rateLimitLoginWindowSeconds,
            rateLimitLoginIpMaxAttempts: $config->rateLimitLoginIpMaxAttempts,
            rateLimitGcProbabilityPercent: 0,
            rateLimitFileTtlSeconds: $config->rateLimitFileTtlSeconds,
            usernameMinLength: $config->usernameMinLength,
            usernameMaxLength: $config->usernameMaxLength,
            fullNameMinLength: $config->fullNameMinLength,
            fullNameMaxLength: $config->fullNameMaxLength,
            emailMaxLength: $config->emailMaxLength,
            shortTextMaxLength: $config->shortTextMaxLength,
            longTextMaxLength: $config->longTextMaxLength,
            reportMinYear: $config->reportMinYear,
            reportMaxYear: $config->reportMaxYear,
            csvDelimiter: $config->csvDelimiter,
            csvEnclosure: $config->csvEnclosure,
            exportMaxCsvRows: $config->exportMaxCsvRows,
            exportMaxPdfRows: $config->exportMaxPdfRows,
            pdfFont: $config->pdfFont,
            pdfPaper: $config->pdfPaper,
            pdfOrientation: $config->pdfOrientation,
            issueReportDisclaimer: $config->issueReportDisclaimer,
            cleaningReportDisclaimer: $config->cleaningReportDisclaimer,
        );

        $ctx = new AppContext($configWithLocalRl);
        for ($i = 0; $i < 10; $i++) {
            $ctx->rateLimiter->hit('global_ip', '203.0.113.55', 10, 60);
        }

        $_SESSION = [];
        $app = new Application($ctx);
        $response = $app->handle(new Request('GET', '/login', [], [], ['REMOTE_ADDR' => '203.0.113.55'], []));

        self::assertSame(429, $response->statusCode);
        $ctx->rateLimiter->clear('global_ip', '203.0.113.55');
        @rmdir($rlDir);
    }

    public function testExpiredSessionOnProtectedPostRedirectsToLoginInsteadOfCsrf403(): void
    {
        $pdo = $this->createSqliteUsersPdo();
        $config = TestConfigFactory::create([
            'app' => ['require_https' => false],
        ]);
        $ctx = new AppContext($config, new ConnectionProvider($config, $pdo));
        $app = new Application($ctx);

        $_SESSION = [
            '_auth_user_id' => 1,
            '_auth_session_version' => 1,
            '_auth_last_activity' => time() - 7200,
        ];

        $response = $app->handle(new Request('POST', '/issues', [], ['_csrf' => 'expired_or_missing'], ['REMOTE_ADDR' => '192.0.2.90'], []));

        self::assertSame(302, $response->statusCode);
        self::assertSame('/login', $response->headers['Location'] ?? null);
        self::assertSame('Sesja wygasła. Zaloguj się ponownie.', $ctx->session->pullFlashError());
    }

    public function testLoginHandlerHandlesUnknownAndActiveAccountsSafely(): void
    {
        $pdo = $this->createSqliteUsersPdo();
        $config = TestConfigFactory::create([
            'app' => ['require_https' => false],
        ]);
        $ctx = new AppContext($config, new ConnectionProvider($config, $pdo));
        $hash = $ctx->passwordHasher->hash('bardzo bezpieczne haslo testowe 123');
        $pdo->prepare(
            "INSERT INTO users (id, username, email, full_name, password_hash, role, is_active, must_change_password, session_version)
             VALUES (1, 'jan.test', 'jan@local.test', 'Jan Test', :hash, 'admin', 1, 0, 1)"
        )->execute(['hash' => $hash]);

        $_SESSION = [];
        $handler = new LoginHandler(
            $config,
            new LoginRepository($pdo),
            $ctx->passwordHasher,
            $ctx->rateLimiter,
            $ctx->session,
            $ctx->csrf,
        );

        $fail = $handler->handle(new LoginInput('nieistniejacy', 'losowe haslo 12345'), '192.0.2.91');
        self::assertFalse($fail->success);
        self::assertFalse($fail->rateLimited);

        $ok = $handler->handle(new LoginInput('jan.test', 'bardzo bezpieczne haslo testowe 123'), '192.0.2.91');
        self::assertTrue($ok->success);
        self::assertSame(1, $ctx->session->userId());
    }

    private function createSqliteUsersPdo(): PDO
    {
        $pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec(
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                email TEXT NOT NULL UNIQUE,
                full_name TEXT NOT NULL,
                password_hash TEXT NOT NULL,
                role TEXT NOT NULL,
                is_active INTEGER NOT NULL DEFAULT 1,
                must_change_password INTEGER NOT NULL DEFAULT 0,
                session_version INTEGER NOT NULL DEFAULT 1
            )'
        );
        return $pdo;
    }
}