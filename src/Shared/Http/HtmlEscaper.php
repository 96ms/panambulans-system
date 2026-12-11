<?php

declare(strict_types=1);

namespace App\Shared\Http;

final class HtmlEscaper
{
    public static function escape(string|int|float|null $value): string
    {
        if ($value === null) {
            return '';
        }

        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
