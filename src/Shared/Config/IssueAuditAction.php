<?php

declare(strict_types=1);

namespace App\Shared\Config;

enum IssueAuditAction: string
{
    case Updated = 'updated';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Updated => 'Edycja',
            self::Cancelled => 'Anulowanie',
        };
    }
}
