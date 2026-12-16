<?php

declare(strict_types=1);

namespace App\Shared\Value;

use InvalidArgumentException;

final readonly class Quantity
{
    private const int SCALE = 1000;
    private const int MAX_WHOLE_DIGITS = 9;
    private const int MAX_MILLI_UNITS = 999_999_999_999;

    private function __construct(private int $milliUnits)
    {
        if ($milliUnits < -self::MAX_MILLI_UNITS || $milliUnits > self::MAX_MILLI_UNITS) {
            throw new InvalidArgumentException('Wartość ilości przekracza maksymalny dopuszczalny zakres.');
        }
    }

    public static function fromString(string $raw): self
    {
        $normalized = str_replace(',', '.', trim($raw));
        if (preg_match('/^(-?)(\d+)(?:\.(\d{1,3}))?$/', $normalized, $matches) !== 1) {
            throw new InvalidArgumentException('Nieprawidłowy format ilości.');
        }

        if (strlen(ltrim($matches[2], '0')) > self::MAX_WHOLE_DIGITS) {
            throw new InvalidArgumentException('Wartość ilości przekracza maksymalny dopuszczalny zakres.');
        }

        $sign = $matches[1] === '-' ? -1 : 1;
        $whole = (int) $matches[2];
        $fracRaw = $matches[3] ?? '';
        $fracPadded = str_pad($fracRaw, 3, '0', STR_PAD_RIGHT);
        $milli = ($whole * self::SCALE) + (int) $fracPadded;

        return new self($sign * $milli);
    }

    public static function fromDatabaseValue(string|int|float $raw): self
    {
        return self::fromString((string) $raw);
    }

    public static function fromMilliUnits(int $milliUnits): self
    {
        return new self($milliUnits);
    }

    public function milliUnits(): int
    {
        return $this->milliUnits;
    }

    public function isPositive(): bool
    {
        return $this->milliUnits > 0;
    }

    public function isZero(): bool
    {
        return $this->milliUnits === 0;
    }

    public function isNegative(): bool
    {
        return $this->milliUnits < 0;
    }

    public function add(self $other): self
    {
        return new self($this->milliUnits + $other->milliUnits);
    }

    public function subtract(self $other): self
    {
        return new self($this->milliUnits - $other->milliUnits);
    }

    public function isGreaterThanOrEqual(self $other): bool
    {
        return $this->milliUnits >= $other->milliUnits;
    }

    public function toDatabaseString(): string
    {
        $sign = $this->milliUnits < 0 ? '-' : '';
        $abs = abs($this->milliUnits);
        $whole = intdiv($abs, self::SCALE);
        $frac = $abs % self::SCALE;

        return sprintf('%s%d.%03d', $sign, $whole, $frac);
    }

    public function toDisplayString(): string
    {
        $db = $this->toDatabaseString();
        if (!str_contains($db, '.')) {
            return $db;
        }

        $trimmed = rtrim(rtrim($db, '0'), '.');
        return $trimmed === '-0' ? '0' : $trimmed;
    }
}
