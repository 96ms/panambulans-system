<?php

declare(strict_types=1);

namespace App\Shared\Database;

use App\Shared\Config\AppConfig;
use PDO;

final class ConnectionProvider
{
    public function __construct(
        private readonly AppConfig $config,
        private ?PDO $pdo = null,
    ) {}

    public function pdo(): PDO
    {
        if (!$this->pdo instanceof PDO) {
            $this->pdo = (new ConnectionFactory($this->config))->create();
        }

        return $this->pdo;
    }
}
