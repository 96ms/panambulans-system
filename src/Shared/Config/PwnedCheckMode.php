<?php

declare(strict_types=1);

namespace App\Shared\Config;

enum PwnedCheckMode: string
{
    case Local = 'local';
    case Hibp = 'hibp';

}
