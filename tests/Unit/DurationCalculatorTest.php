<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Features\CleaningLogs\DurationCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DurationCalculatorTest extends TestCase
{
    public function testCalculatesSameDayDuration(): void
    {
        $calc = new DurationCalculator(720);
        self::assertSame(75, $calc->calculateMinutes('08:15', '09:30', false));
    }

    public function testCalculatesMidnightCrossingDurationWhenChecked(): void
    {
        $calc = new DurationCalculator(720);
        self::assertSame(75, $calc->calculateMinutes('23:30', '00:45', true));
    }

    public function testRejectsEndBeforeStartWithoutMidnightFlag(): void
    {
        $calc = new DurationCalculator(720);
        $this->expectException(InvalidArgumentException::class);
        $calc->calculateMinutes('10:00', '09:00', false);
    }

    public function testRejectsDurationAboveConfiguredLimit(): void
    {
        $calc = new DurationCalculator(720);
        $this->expectException(InvalidArgumentException::class);
        $calc->calculateMinutes('08:00', '22:00', false);
    }
}
