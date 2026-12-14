<?php

declare(strict_types=1);

use App\App\AppContext;
use App\App\Application;
use App\Shared\Config\AppConfig;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use Dotenv\Dotenv;

error_reporting(E_ALL);
ini_set('display_errors', '0');

$rootPath = dirname(__DIR__);
require $rootPath . '/vendor/autoload.php';

try {
    if (is_file($rootPath . '/.env')) {
        Dotenv::createImmutable($rootPath)->load();
    }

    $rawConfig = require $rootPath . '/config/app.php';
    if (!is_array($rawConfig)) {
        throw new RuntimeException('Invalid configuration file.');
    }

    $config = AppConfig::fromArray($rootPath, $rawConfig);
    date_default_timezone_set($config->timezone);

    $application = new Application(new AppContext($config));
    $request = Request::fromGlobals($config->basePath);
    $response = $application->handle($request);
    $response->send();
} catch (Throwable $exception) {
    $logsDir = $rootPath . '/storage/logs';
    if (!is_dir($logsDir)) {
        @mkdir($logsDir, 0o750, true);
    }
    $line = sprintf(
        "[%s] Bootstrap %s: %s in %s:%d\n",
        date('Y-m-d H:i:s'),
        $exception::class,
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine()
    );
    @file_put_contents($logsDir . '/app.log', $line, FILE_APPEND | LOCK_EX);

    $debug = filter_var($_ENV['APP_DEBUG'] ?? 'false', FILTER_VALIDATE_BOOL);
    $msg = $debug
        ? htmlspecialchars($exception->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        : 'Wystąpił błąd uruchomienia aplikacji.';

    Response::html('<!DOCTYPE html><html lang="pl"><head><meta charset="UTF-8"><title>500</title></head><body><h1>500: Błąd serwera</h1><p>' . $msg . '</p></body></html>', 500)
        ->send();
}
