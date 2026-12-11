<?php

declare(strict_types=1);

namespace App\Shared\Config;

enum PasswordHashAlgorithm: string
{
    case Argon2id = 'argon2id';
    case Bcrypt = 'bcrypt';
}
