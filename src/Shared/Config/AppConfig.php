<?php

declare(strict_types=1);

namespace App\Shared\Config;

use RuntimeException;

final readonly class AppConfig
{
    public function __construct(
        public string $rootPath,
        public string $appName,
        public string $env,
        public bool $debug,
        public string $appUrl,
        public string $basePath,
        public string $timezone,
        public bool $requireHttps,
        public bool $trustProxyHeaders,
        public array $trustedProxies,
        public int $paginationPerPage,
        public int $cleaningMaxDurationMinutes,
        public string $templatesPath,
        public string $logsPath,
        public string $logFile,
        public string $sessionsPath,
        public string $rateLimitPath,
        public string $dbHost,
        public int $dbPort,
        public string $dbDatabase,
        public string $dbUsername,
        public string $dbPassword,
        public string $dbCharset,
        public string $sessionName,
        public int $sessionIdleTimeoutSeconds,
        public PasswordHashAlgorithm $passwordAlgo,
        public int $argon2MemoryCost,
        public int $argon2TimeCost,
        public int $argon2Threads,
        public int $bcryptCost,
        public int $passwordMinLength,
        public int $passwordMaxBytesArgon2,
        public int $passwordMaxBytesBcrypt,
        public int $passwordFragmentMinLength,
        public PwnedCheckMode $passwordPwnedMode,
        public string $hibpApiBaseUrl,
        public string $hibpUserAgent,
        public int $hibpTimeoutSeconds,
        public array $weakPasswords,
        public int $hstsMaxAge,
        public string $cspPolicy,
        public int $rateLimitGlobalMaxRequests,
        public int $rateLimitGlobalWindowSeconds,
        public int $rateLimitLoginMaxAttempts,
        public int $rateLimitLoginWindowSeconds,
        public int $rateLimitLoginIpMaxAttempts,
        public int $rateLimitGcProbabilityPercent,
        public int $rateLimitFileTtlSeconds,
        public int $usernameMinLength,
        public int $usernameMaxLength,
        public int $fullNameMinLength,
        public int $fullNameMaxLength,
        public int $emailMaxLength,
        public int $shortTextMaxLength,
        public int $longTextMaxLength,
        public int $reportMinYear,
        public int $reportMaxYear,
        public string $csvDelimiter,
        public string $csvEnclosure,
        public int $exportMaxCsvRows,
        public int $exportMaxPdfRows,
        public string $pdfFont,
        public string $pdfPaper,
        public string $pdfOrientation,
        public string $issueReportDisclaimer,
        public string $cleaningReportDisclaimer,
    ) {}

    public static function fromArray(string $rootPath, array $raw): self
    {
        $root = rtrim($rootPath, '/');
        $app = self::section($raw, 'app');
        $paths = self::section($raw, 'paths');
        $db = self::section($raw, 'db');
        $session = self::section($raw, 'session');
        $security = self::section($raw, 'security');
        $rateLimit = self::section($raw, 'rate_limit');
        $limits = self::section($raw, 'limits');
        $export = self::section($raw, 'export');

        $appUrl = trim(self::requireString($app, 'url'));
        if (filter_var($appUrl, FILTER_VALIDATE_URL) === false) {
            throw new RuntimeException('Invalid APP_URL configuration.');
        }

        $env = self::requireString($app, 'env');
        $dbPassword = self::stringVal($db, 'password');
        if ($env === 'production' && $dbPassword === '') {
            throw new RuntimeException('DB_PASSWORD cannot be empty in production.');
        }

        $basePath = '/' . trim(self::stringVal($app, 'base_path'), '/');
        if ($basePath === '/') {
            $basePath = '';
        }

        $trustedProxiesRaw = $app['trusted_proxies'] ?? [];
        if (!is_array($trustedProxiesRaw)) {
            throw new RuntimeException('trusted_proxies configuration must be an array.');
        }
        $trustedProxies = array_values(array_filter(
            array_map(static fn(mixed $v): string => is_scalar($v) ? trim((string) $v) : '', $trustedProxiesRaw),
            static fn(string $v): bool => $v !== '',
        ));

        $algo = PasswordHashAlgorithm::tryFrom(strtolower(self::stringVal($security, 'password_algo')));
        if ($algo === null) {
            throw new RuntimeException('Invalid PASSWORD_ALGO configuration.');
        }

        $pwnedMode = PwnedCheckMode::tryFrom(strtolower(self::stringVal($security, 'password_pwned_mode')));
        if ($pwnedMode === null) {
            throw new RuntimeException('Invalid PASSWORD_PWNED_MODE configuration.');
        }

        $minLen = self::intVal($security, 'password_min_length');
        if ($minLen < 12) {
            throw new RuntimeException('PASSWORD_MIN_LENGTH must be at least 12.');
        }

        $weakList = $security['weak_passwords'] ?? [];
        if (!is_array($weakList)) {
            throw new RuntimeException('weak_passwords configuration must be an array.');
        }

        $gcProbability = array_key_exists('gc_probability_percent', $rateLimit)
            ? max(0, min(100, self::intVal($rateLimit, 'gc_probability_percent')))
            : 2;
        $fileTtl = array_key_exists('file_ttl_seconds', $rateLimit)
            ? max(60, self::intVal($rateLimit, 'file_ttl_seconds'))
            : 3600;
        $maxCsvRows = array_key_exists('max_csv_rows', $export)
            ? max(100, self::intVal($export, 'max_csv_rows'))
            : 10000;
        $maxPdfRows = array_key_exists('max_pdf_rows', $export)
            ? max(50, self::intVal($export, 'max_pdf_rows'))
            : 1000;

        $reportMinYear = max(1970, self::intVal($limits, 'report_min_year'));
        $reportMaxYear = max($reportMinYear, self::intVal($limits, 'report_max_year'));

        return new self(
            rootPath: $root,
            appName: self::requireString($app, 'name'),
            env: $env,
            debug: (bool) ($app['debug'] ?? false),
            appUrl: rtrim($appUrl, '/'),
            basePath: $basePath,
            timezone: self::requireString($app, 'timezone'),
            requireHttps: (bool) ($app['require_https'] ?? true),
            trustProxyHeaders: (bool) ($app['trust_proxy_headers'] ?? false),
            trustedProxies: $trustedProxies,
            paginationPerPage: max(5, min(200, self::intVal($app, 'pagination_per_page'))),
            cleaningMaxDurationMinutes: max(60, min(1440, self::intVal($app, 'cleaning_max_duration_minutes'))),
            templatesPath: $root . '/' . trim(self::requireString($paths, 'templates'), '/'),
            logsPath: $root . '/' . trim(self::requireString($paths, 'logs'), '/'),
            logFile: self::requireString($paths, 'log_file'),
            sessionsPath: $root . '/' . trim(self::requireString($paths, 'sessions'), '/'),
            rateLimitPath: $root . '/' . trim(self::requireString($paths, 'ratelimit'), '/'),
            dbHost: self::requireString($db, 'host'),
            dbPort: max(1, self::intVal($db, 'port')),
            dbDatabase: self::requireString($db, 'database'),
            dbUsername: self::requireString($db, 'username'),
            dbPassword: $dbPassword,
            dbCharset: self::requireString($db, 'charset'),
            sessionName: self::requireString($session, 'name'),
            sessionIdleTimeoutSeconds: max(60, self::intVal($session, 'idle_timeout_seconds')),
            passwordAlgo: $algo,
            argon2MemoryCost: max(16384, self::intVal($security, 'argon2_memory_cost')),
            argon2TimeCost: max(2, self::intVal($security, 'argon2_time_cost')),
            argon2Threads: max(1, self::intVal($security, 'argon2_threads')),
            bcryptCost: max(10, min(15, self::intVal($security, 'bcrypt_cost'))),
            passwordMinLength: $minLen,
            passwordMaxBytesArgon2: max(64, self::intVal($security, 'password_max_bytes_argon2')),
            passwordMaxBytesBcrypt: min(72, max(12, self::intVal($security, 'password_max_bytes_bcrypt'))),
            passwordFragmentMinLength: max(2, self::intVal($security, 'password_fragment_min_length')),
            passwordPwnedMode: $pwnedMode,
            hibpApiBaseUrl: rtrim(self::requireString($security, 'hibp_api_base_url'), '/') . '/',
            hibpUserAgent: self::requireString($security, 'hibp_user_agent'),
            hibpTimeoutSeconds: max(1, min(10, self::intVal($security, 'hibp_timeout_seconds'))),
            weakPasswords: array_values(array_map(
                static fn(mixed $item): string => is_scalar($item) ? (string) $item : '',
                $weakList,
            )),
            hstsMaxAge: max(0, self::intVal($security, 'hsts_max_age')),
            cspPolicy: self::requireString($security, 'csp_policy'),
            rateLimitGlobalMaxRequests: max(10, self::intVal($rateLimit, 'global_max_requests')),
            rateLimitGlobalWindowSeconds: max(10, self::intVal($rateLimit, 'global_window_seconds')),
            rateLimitLoginMaxAttempts: max(3, self::intVal($rateLimit, 'login_max_attempts')),
            rateLimitLoginWindowSeconds: max(30, self::intVal($rateLimit, 'login_window_seconds')),
            rateLimitLoginIpMaxAttempts: max(5, self::intVal($rateLimit, 'login_ip_max_attempts')),
            rateLimitGcProbabilityPercent: $gcProbability,
            rateLimitFileTtlSeconds: $fileTtl,
            usernameMinLength: max(2, self::intVal($limits, 'username_min')),
            usernameMaxLength: max(16, self::intVal($limits, 'username_max')),
            fullNameMinLength: max(2, self::intVal($limits, 'full_name_min')),
            fullNameMaxLength: max(32, self::intVal($limits, 'full_name_max')),
            emailMaxLength: max(64, self::intVal($limits, 'email_max')),
            shortTextMaxLength: max(100, self::intVal($limits, 'short_text_max')),
            longTextMaxLength: max(200, self::intVal($limits, 'long_text_max')),
            reportMinYear: $reportMinYear,
            reportMaxYear: $reportMaxYear,
            csvDelimiter: self::requireString($export, 'csv_delimiter'),
            csvEnclosure: self::requireString($export, 'csv_enclosure'),
            exportMaxCsvRows: $maxCsvRows,
            exportMaxPdfRows: $maxPdfRows,
            pdfFont: self::requireString($export, 'pdf_font'),
            pdfPaper: self::requireString($export, 'pdf_paper'),
            pdfOrientation: self::requireString($export, 'pdf_orientation'),
            issueReportDisclaimer: self::requireString($export, 'issue_disclaimer'),
            cleaningReportDisclaimer: self::requireString($export, 'cleaning_disclaimer'),
        );
    }

    private static function section(array $raw, string $key): array
    {
        if (!isset($raw[$key]) || !is_array($raw[$key])) {
            throw new RuntimeException(sprintf('Missing config section: %s', $key));
        }

        return $raw[$key];
    }

    private static function requireString(array $data, string $key): string
    {
        $val = self::stringVal($data, $key);
        if (trim($val) === '') {
            throw new RuntimeException(sprintf('Missing required config value: %s', $key));
        }

        return $val;
    }

    private static function stringVal(array $data, string $key): string
    {
        $val = $data[$key] ?? '';
        return is_scalar($val) ? (string) $val : '';
    }

    private static function intVal(array $data, string $key): int
    {
        $val = $data[$key] ?? 0;
        return is_numeric($val) ? (int) $val : 0;
    }
}
