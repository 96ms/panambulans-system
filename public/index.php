<?php

declare(strict_types=1);

use App\App\AppContext;
use App\App\Application;
use App\Shared\Config\AppConfig;
use App\Shared\Http\Request;
use Dotenv\Dotenv;

error_reporting(E_ALL);
ini_set('display_errors', '0');

$rootPath = dirname(__DIR__);
require $rootPath . '/vendor/autoload.php';

if (is_file($rootPath . '/.env')) {
    Dotenv::createImmutable($rootPath)->load();
}

$config = AppConfig::fromArray($rootPath, require $rootPath . '/config/app.php');
date_default_timezone_set($config->timezone);

$application = new Application(new AppContext($config));
$request = Request::fromGlobals($config->basePath);
$response = $application->handle($request);
$response->send();