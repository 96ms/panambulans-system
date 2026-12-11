<?php

declare(strict_types=1);

namespace Tests;

use App\Shared\Config\AppConfig;

final class TestConfigFactory
{
    public static function create(array $overrides = []): AppConfig
    {
        $root = dirname(__DIR__);
        $raw = require $root . '/config/app.php';
        $raw['app']['env'] = 'test';
        $raw['app']['url'] = 'https://localhost';
        $raw['db']['host'] = '127.0.0.1';
        $raw['db']['database'] = 'ambulance_stock_test';
        $raw['db']['username'] = 'test_user';
        $raw['db']['password'] = 'test_pass';

        foreach ($overrides as $section => $values) {
            if (is_array($values) && isset($raw[$section]) && is_array($raw[$section])) {
                $raw[$section] = array_merge($raw[$section], $values);
            }
        }

        return AppConfig::fromArray($root, $raw);
    }
}
