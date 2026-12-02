<?php

declare(strict_types=1);

namespace App\Shared\Database;

use App\Shared\Config\AppConfig;
use PDO;

final readonly class ConnectionFactory
{
    public function __construct(private AppConfig $config)
    {
    }

    public function create(): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $this->config->dbHost,
            $this->config->dbPort,
            $this->config->dbDatabase,
            $this->config->dbCharset
        );

        return new PDO(
            $dsn,
            $this->config->dbUsername,
            $this->config->dbPassword,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]
        );
    }
}