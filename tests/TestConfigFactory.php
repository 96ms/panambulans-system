<?php

declare(strict_types=1);

namespace Tests;

use App\Shared\Config\AppConfig;
use RuntimeException;

final class TestConfigFactory
{
    public static function create(array $overrides = []): AppConfig
    {
        $root = dirname(__DIR__);
        $raw = require $root . '/config/app.php';
        if (!is_array($raw)) {
            throw new RuntimeException('Invalid test configuration.');
        }

        $rawApp = is_array($raw['app'] ?? null) ? $raw['app'] : [];
        $rawDb = is_array($raw['db'] ?? null) ? $raw['db'] : [];

        $raw['app'] = array_merge($rawApp, [
            'env' => 'test',
            'url' => 'https://localhost',
        ]);
        $raw['db'] = array_merge($rawDb, [
            'host' => '127.0.0.1',
            'database' => 'ambulance_stock_test',
            'username' => 'test_user',
            'password' => 'test_pass',
        ]);

        foreach ($overrides as $section => $values) {
            if (is_array($values) && isset($raw[$section]) && is_array($raw[$section])) {
                $raw[$section] = array_merge($raw[$section], $values);
            }
        }

        return AppConfig::fromArray($root, $raw);
    }
}
