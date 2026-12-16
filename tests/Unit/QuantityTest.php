<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Shared\Value\Quantity;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class QuantityTest extends TestCase
{
    public function testParsesAndFormatsDecimalWithoutFloatDrift(): void
    {
        $a = Quantity::fromString('1.5');
        $b = Quantity::fromString('0,255');
        $sum = $a->add($b);

        self::assertSame('1.755', $sum->toDatabaseString());
        self::assertSame('1.755', $sum->toDisplayString());
        self::assertSame('2', Quantity::fromString('2.000')->toDisplayString());
    }

    public function testRejectsMoreThanThreeDecimalPlaces(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Quantity::fromString('1.2345');
    }

    public function testRejectsArithmeticOverflowBeyondSqlDecimalRange(): void
    {
        $max = Quantity::fromString('999999999.999');
        $one = Quantity::fromString('0.001');

        $this->expectException(InvalidArgumentException::class);
        $max->add($one);
    }
}
