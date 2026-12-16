<?php

declare(strict_types=1);

use App\Features\AdminUsers\AdminUserHandler;
use App\Features\AdminUsers\AdminUserRepository;
use App\Shared\Config\AppConfig;
use App\Shared\Config\UserRole;
use App\Shared\Database\ConnectionFactory;
use App\Shared\Security\HibpClient;
use App\Shared\Security\PasswordHasher;
use App\Shared\Security\PasswordPolicyValidator;
use App\Shared\Value\Cast;
use Dotenv\Dotenv;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$rootPath = dirname(__DIR__);
require $rootPath . '/vendor/autoload.php';

if (is_file($rootPath . '/.env')) {
    Dotenv::createImmutable($rootPath)->load();
}

$rawConfig = require $rootPath . '/config/app.php';
if (!is_array($rawConfig)) {
    fwrite(STDERR, "Nieprawidłowy plik konfiguracji.\n");
    exit(1);
}

$config = AppConfig::fromArray($rootPath, $rawConfig);
$pdo = (new ConnectionFactory($config))->create();

$username = $argv[1] ?? '';
$email = $argv[2] ?? '';
$fullName = $argv[3] ?? '';
$password = $argv[4] ?? '';

if ($username === '' || $email === '' || $fullName === '' || $password === '') {
    fwrite(STDERR, "Użycie: php bin/create-admin.php <username> <email> \"<full_name>\" \"<password>\"\n");
    exit(1);
}

$handler = new AdminUserHandler(
    $config,
    new AdminUserRepository($pdo),
    new PasswordHasher($config),
    new PasswordPolicyValidator($config, new HibpClient($config)),
);

$errors = $handler->createUser($username, $email, $fullName, UserRole::Admin->value, $password, false);
if ($errors !== []) {
    foreach ($errors as $error) {
        fwrite(STDERR, 'Błąd: ' . Cast::string($error) . "\n");
    }
    exit(1);
}

fwrite(STDOUT, "Konto administratora zostało utworzone pomyślnie.\n");
