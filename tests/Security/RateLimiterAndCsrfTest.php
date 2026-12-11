<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Shared\Auth\SessionManager;
use App\Shared\Http\HttpsEnforcer;
use App\Shared\Security\CsrfTokenManager;
use App\Shared\Security\FileRateLimiter;
use PHPUnit\Framework\TestCase;
use Tests\TestConfigFactory;

// yeah i dont like writing tests :/
final class RateLimiterAndCsrfTest extends TestCase
{
    public function testRateLimiterBlocksAfterMaxAttempts(): void
    {
        $dir = sys_get_temp_dir() . '/rl_test_' . bin2hex(random_bytes(4));
        $limiter = new FileRateLimiter($dir);

        self::assertTrue($limiter->hit('login', '192.0.2.1', 3, 60));
        self::assertTrue($limiter->hit('login', '192.0.2.1', 3, 60));
        self::assertTrue($limiter->hit('login', '192.0.2.1', 3, 60));
        self::assertFalse($limiter->hit('login', '192.0.2.1', 3, 60));
        self::assertTrue($limiter->tooManyAttempts('login', '192.0.2.1', 3, 60));

        $limiter->clear('login', '192.0.2.1');
        self::assertFalse($limiter->tooManyAttempts('login', '192.0.2.1', 3, 60));
        @rmdir($dir);
    }

    public function testCsrfVerificationAndRotation(): void
    {
        $_SESSION = [];
        $config = TestConfigFactory::create([
            'app' => ['require_https' => false],
        ]);
        $session = new SessionManager($config, new HttpsEnforcer($config));
        $csrf = new CsrfTokenManager($session);

        $token = $csrf->token();
        self::assertTrue($csrf->verify($token));
        self::assertFalse($csrf->verify('invalid_token'));

        $rotated = $csrf->rotate();
        self::assertNotSame($token, $rotated);
        self::assertFalse($csrf->verify($token));
        self::assertTrue($csrf->verify($rotated));
    }
}
