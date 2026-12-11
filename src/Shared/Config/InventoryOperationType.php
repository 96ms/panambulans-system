<?php

declare(strict_types=1);

namespace App\Shared\Config;

enum InventoryOperationType: string
{
    case Receipt = 'receipt';
    case ReceiptCorrection = 'receipt_correction';
    case Issue = 'issue';
    case IssueEditAdjustment = 'issue_edit_adjustment';
    case IssueCancel = 'issue_cancel';

    public function label(): string
    {
        return match ($this) {
            self::Receipt => 'Przyjęcie',
            self::ReceiptCorrection => 'Korekta przyjęcia',
            self::Issue => 'Wydanie do ambulansu',
            self::IssueEditAdjustment => 'Korekta edycji wydania',
            self::IssueCancel => 'Anulowanie wydania',
        };
    }
}
