<?php

declare(strict_types=1);

namespace App\Shared\Config;

enum IssueAuditAction: string
{
    case Updated = 'updated';
    case Cancelled = 'cancelled';
}
