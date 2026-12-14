<?php

declare(strict_types=1);

$envStr = static fn(string $key, string $default): string => isset($_ENV[$key]) && is_scalar($_ENV[$key]) ? (string) $_ENV[$key] : $default;
$envInt = static fn(string $key, int $default): int => isset($_ENV[$key]) && is_numeric($_ENV[$key]) ? (int) $_ENV[$key] : $default;
$envBool = static fn(string $key, string $default): bool => filter_var($envStr($key, $default), FILTER_VALIDATE_BOOL);

return [
    'app' => [
        'name' => $envStr('APP_NAME', 'panambulans'),
        'env' => $envStr('APP_ENV', 'production'),
        'debug' => $envBool('APP_DEBUG', 'false'),
        'url' => $envStr('APP_URL', ''),
        'base_path' => $envStr('APP_BASE_PATH', ''),
        'timezone' => $envStr('APP_TIMEZONE', 'Europe/Warsaw'),
        'require_https' => $envBool('REQUIRE_HTTPS', 'false'),
        'trust_proxy_headers' => $envBool('TRUST_PROXY_HEADERS', 'false'),
        'trusted_proxies' => array_values(array_filter(
            array_map('trim', explode(',', $envStr('TRUSTED_PROXIES', ''))),
            static fn(string $cidr): bool => $cidr !== '',
        )),
        'pagination_per_page' => $envInt('PAGINATION_PER_PAGE', 25),
        'cleaning_max_duration_minutes' => $envInt('CLEANING_MAX_DURATION_MINUTES', 720),
    ],
    'paths' => [
        'templates' => 'templates',
        'logs' => 'storage/logs',
        'log_file' => 'app.log',
        'sessions' => 'storage/sessions',
        'ratelimit' => 'storage/ratelimit',
    ],
    'db' => [
        'host' => $envStr('DB_HOST', ''),
        'port' => $envInt('DB_PORT', 3306),
        'database' => $envStr('DB_DATABASE', ''),
        'username' => $envStr('DB_USERNAME', ''),
        'password' => $envStr('DB_PASSWORD', ''),
        'charset' => $envStr('DB_CHARSET', 'utf8mb4'),
    ],
    'session' => [
        'name' => $envStr('SESSION_NAME', 'PANAMBULANS_SESSID'),
        'idle_timeout_seconds' => $envInt('SESSION_IDLE_TIMEOUT_SECONDS', 1800),
    ],
    'security' => [
        'password_algo' => $envStr('PASSWORD_ALGO', 'argon2id'),
        'argon2_memory_cost' => $envInt('PASSWORD_ARGON2_MEMORY_COST', 65536),
        'argon2_time_cost' => $envInt('PASSWORD_ARGON2_TIME_COST', 4),
        'argon2_threads' => $envInt('PASSWORD_ARGON2_THREADS', 1),
        'bcrypt_cost' => $envInt('PASSWORD_BCRYPT_COST', 12),
        'password_min_length' => $envInt('PASSWORD_MIN_LENGTH', 12),
        'password_max_bytes_argon2' => 256,
        'password_max_bytes_bcrypt' => 72,
        'password_fragment_min_length' => 3,
        'password_pwned_mode' => $envStr('PASSWORD_PWNED_MODE', 'local'),
        'hibp_api_base_url' => 'https://api.pwnedpasswords.com/range/',
        'hibp_user_agent' => 'InternalPanAmbulans/1.0',
        'hibp_timeout_seconds' => $envInt('PASSWORD_HIBP_TIMEOUT_SECONDS', 2),
        'weak_passwords' => require __DIR__ . '/weak_passwords.php',
        'hsts_max_age' => 31536000,
        'csp_policy' => "default-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'",
    ],
    'rate_limit' => [
        'global_max_requests' => $envInt('RATE_LIMIT_GLOBAL_MAX_REQUESTS', 120),
        'global_window_seconds' => $envInt('RATE_LIMIT_GLOBAL_WINDOW_SECONDS', 60),
        'login_max_attempts' => $envInt('RATE_LIMIT_LOGIN_MAX_ATTEMPTS', 5),
        'login_window_seconds' => $envInt('RATE_LIMIT_LOGIN_WINDOW_SECONDS', 300),
        'login_ip_max_attempts' => $envInt('RATE_LIMIT_LOGIN_IP_MAX_ATTEMPTS', 15),
        'gc_probability_percent' => $envInt('RATE_LIMIT_GC_PROBABILITY_PERCENT', 2),
        'file_ttl_seconds' => $envInt('RATE_LIMIT_FILE_TTL_SECONDS', 3600),
    ],
    'limits' => [
        'username_min' => 3,
        'username_max' => 64,
        'full_name_min' => 3,
        'full_name_max' => 150,
        'email_max' => 190,
        'short_text_max' => 500,
        'long_text_max' => 2000,
        'report_min_year' => 2020,
        'report_max_year' => 2100,
    ],
    'export' => [
        'csv_delimiter' => ';',
        'csv_enclosure' => '"',
        'max_csv_rows' => $envInt('EXPORT_MAX_CSV_ROWS', 10000),
        'max_pdf_rows' => $envInt('EXPORT_MAX_PDF_ROWS', 1000),
        'pdf_font' => 'DejaVu Sans',
        'pdf_paper' => 'A4',
        'pdf_orientation' => 'landscape',
        'issue_disclaimer' => 'Raport przedstawia ilości przekazane z magazynu głównego do ambulansów i nie jest równoznaczny z faktycznym zużyciem.',
        'cleaning_disclaimer' => 'Zestawienie sporządzono na podstawie zatwierdzonych kart sprzątania ambulansów.',
    ],
];
