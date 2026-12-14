<?php

declare(strict_types=1);

namespace App\Shared\Auth;

use App\Shared\Config\AppConfig;
use App\Shared\Http\HttpsEnforcer;
use App\Shared\Http\Request;

final class SessionManager
{
    private const string KEY_USER_ID = '_auth_user_id';
    private const string KEY_SESSION_VERSION = '_auth_session_version';
    private const string KEY_LAST_ACTIVITY = '_auth_last_activity';
    private const string KEY_FLASH_SUCCESS = '_flash_success';
    private const string KEY_FLASH_ERROR = '_flash_error';

    private bool $started = false;

    public function __construct(
        private readonly AppConfig $config,
        private readonly HttpsEnforcer $httpsEnforcer,
    ) {}

    public function start(Request $request): void
    {
        if ($this->started || session_status() === PHP_SESSION_ACTIVE) {
            $this->started = true;
            return;
        }

        if (!is_dir($this->config->sessionsPath)) {
            @mkdir($this->config->sessionsPath, 0o750, true);
        }

        if (!headers_sent()) {
            session_save_path($this->config->sessionsPath);
            session_name($this->config->sessionName);

            $isSecure = $this->config->requireHttps || $this->httpsEnforcer->isSecureRequest($request);

            session_set_cookie_params([
                'lifetime' => 0,
                'path' => $this->config->basePath === '' ? '/' : $this->config->basePath,
                'domain' => '',
                'secure' => $isSecure,
                'httponly' => true,
                'samesite' => 'Strict',
            ]);

            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.gc_maxlifetime', (string) max(1800, $this->config->sessionIdleTimeoutSeconds));

            session_start();
            $this->started = true;
            return;
        }

        $_SESSION ??= [];
        $this->started = true;
    }

    public function login(int $userId, int $sessionVersion): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION[self::KEY_USER_ID] = $userId;
        $_SESSION[self::KEY_SESSION_VERSION] = $sessionVersion;
        $_SESSION[self::KEY_LAST_ACTIVITY] = time();
    }

    public function invalidate(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public function isIdleExpired(): bool
    {
        if ($this->userId() === null) {
            return false;
        }

        $last = $_SESSION[self::KEY_LAST_ACTIVITY] ?? 0;
        $lastTime = is_int($last) ? $last : 0;
        return (time() - $lastTime) > $this->config->sessionIdleTimeoutSeconds;
    }

    public function touchActivity(): void
    {
        if ($this->userId() !== null) {
            $_SESSION[self::KEY_LAST_ACTIVITY] = time();
        }
    }

    public function userId(): ?int
    {
        $val = $_SESSION[self::KEY_USER_ID] ?? null;
        return is_int($val) && $val > 0 ? $val : null;
    }

    public function sessionVersion(): int
    {
        $val = $_SESSION[self::KEY_SESSION_VERSION] ?? 0;
        return is_int($val) ? $val : 0;
    }

    public function updateSessionVersion(int $version): void
    {
        $_SESSION[self::KEY_SESSION_VERSION] = $version;
    }

    public function logout(): void
    {
        $_SESSION = [];

        $sessionName = session_name();
        if (ini_get('session.use_cookies') !== false && $sessionName !== false && $sessionName !== '') {
            $params = session_get_cookie_params();
            setcookie(
                $sessionName,
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => (bool) $params['secure'],
                    'httponly' => (bool) $params['httponly'],
                    'samesite' => 'Strict',
                ]
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        $this->started = false;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function getString(string $key): string
    {
        $val = $_SESSION[$key] ?? '';
        return is_string($val) ? $val : '';
    }

    public function flashSuccess(string $message): void
    {
        $_SESSION[self::KEY_FLASH_SUCCESS] = $message;
    }

    public function flashError(string $message): void
    {
        $_SESSION[self::KEY_FLASH_ERROR] = $message;
    }

    public function pullFlashSuccess(): ?string
    {
        $val = $_SESSION[self::KEY_FLASH_SUCCESS] ?? null;
        unset($_SESSION[self::KEY_FLASH_SUCCESS]);
        return is_string($val) ? $val : null;
    }

    public function pullFlashError(): ?string
    {
        $val = $_SESSION[self::KEY_FLASH_ERROR] ?? null;
        unset($_SESSION[self::KEY_FLASH_ERROR]);
        return is_string($val) ? $val : null;
    }
}
