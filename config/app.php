<?php

declare(strict_types=1);

return [
    'app' => [
        'name' => $_ENV['APP_NAME'] ?? 'panambulans',
        'env' => $_ENV['APP_ENV'] ?? 'production',
        'debug' => filter_var($_ENV['APP_DEBUG'] ?? 'false', FILTER_VALIDATE_BOOL),
        'url' => $_ENV['APP_URL'] ?? '',
        'base_path' => $_ENV['APP_BASE_PATH'] ?? '',
        'timezone' => $_ENV['APP_TIMEZONE'] ?? 'Europe/Warsaw',
        'require_https' => filter_var($_ENV['REQUIRE_HTTPS'] ?? 'false', FILTER_VALIDATE_BOOL),
        'trust_proxy_headers' => filter_var($_ENV['TRUST_PROXY_HEADERS'] ?? 'false', FILTER_VALIDATE_BOOL),
        'pagination_per_page' => (int) ($_ENV['PAGINATION_PER_PAGE'] ?? 25),
        'cleaning_max_duration_minutes' => (int) ($_ENV['CLEANING_MAX_DURATION_MINUTES'] ?? 2137),
    ],
    'paths' => [
        'templates' => 'templates',
        'logs' => 'storage/logs',
        'log_file' => 'app.log',
        'sessions' => 'storage/sessions',
        'ratelimit' => 'storage/ratelimit',
    ],
    'db' => [
        'host' => $_ENV['DB_HOST'] ?? '',
        'port' => (int) ($_ENV['DB_PORT'] ?? 3306),
        'database' => $_ENV['DB_DATABASE'] ?? '',
        'username' => $_ENV['DB_USERNAME'] ?? '',
        'password' => $_ENV['DB_PASSWORD'] ?? '',
        'charset' => $_ENV['DB_CHARSET'] ?? 'utf8mb4',
    ],
    'session' => [
        'name' => $_ENV['SESSION_NAME'] ?? 'TEST_SESSID',
        'idle_timeout_seconds' => (int) ($_ENV['SESSION_IDLE_TIMEOUT_SECONDS'] ?? 1800),
    ],
    'security' => [
        'password_algo' => $_ENV['PASSWORD_ALGO'] ?? 'argon2id',
        'argon2_memory_cost' => (int) ($_ENV['PASSWORD_ARGON2_MEMORY_COST'] ?? 65536),
        'argon2_time_cost' => (int) ($_ENV['PASSWORD_ARGON2_TIME_COST'] ?? 4),
        'argon2_threads' => (int) ($_ENV['PASSWORD_ARGON2_THREADS'] ?? 1),
        'bcrypt_cost' => (int) ($_ENV['PASSWORD_BCRYPT_COST'] ?? 12),
        'password_min_length' => (int) ($_ENV['PASSWORD_MIN_LENGTH'] ?? 12),
        'password_max_bytes_argon2' => 256,
        'password_max_bytes_bcrypt' => 72,
        'password_fragment_min_length' => 3,
        'password_pwned_mode' => $_ENV['PASSWORD_PWNED_MODE'] ?? 'local',
        'hibp_api_base_url' => 'https://api.pwnedpasswords.com/range/',
        'hibp_user_agent' => 'InternalPanAmbulans/1.0',
        'hibp_timeout_seconds' => (int) ($_ENV['PASSWORD_HIBP_TIMEOUT_SECONDS'] ?? 2),
        'weak_passwords' => require __DIR__ . '/weak_passwords.php',
        'hsts_max_age' => 31536000,
        'csp_policy' => "default-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'",
    ],
    'rate_limit' => [
        'global_max_requests' => (int) ($_ENV['RATE_LIMIT_GLOBAL_MAX_REQUESTS'] ?? 120),
        'global_window_seconds' => (int) ($_ENV['RATE_LIMIT_GLOBAL_WINDOW_SECONDS'] ?? 60),
        'login_max_attempts' => (int) ($_ENV['RATE_LIMIT_LOGIN_MAX_ATTEMPTS'] ?? 5),
        'login_window_seconds' => (int) ($_ENV['RATE_LIMIT_LOGIN_WINDOW_SECONDS'] ?? 300),
        'login_ip_max_attempts' => (int) ($_ENV['RATE_LIMIT_LOGIN_IP_MAX_ATTEMPTS'] ?? 15),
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
        'pdf_font' => 'Comic Sans', # xd
        'pdf_paper' => 'A4',
        'pdf_orientation' => 'landscape',
        'issue_disclaimer' => '121331313313331313313', # to impl
        'cleaning_disclaimer' => '122121213131313', # to impl
    ],
];