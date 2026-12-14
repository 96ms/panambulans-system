<?php

declare(strict_types=1);

namespace App\Shared\Value;

final class Cast
{
    public static function int(mixed $value, int $default = 0): int
    {
        return is_numeric($value) ? (int) $value : $default;
    }

    public static function string(mixed $value, string $default = ''): string
    {
        return is_scalar($value) ? (string) $value : $default;
    }

    public static function row(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    public static function join(array $items, string $separator = ' '): string
    {
        return implode($separator, array_filter($items, is_string(...)));
    }
}
