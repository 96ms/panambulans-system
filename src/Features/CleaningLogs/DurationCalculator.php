<?php

declare(strict_types=1);

namespace App\Features\CleaningLogs;

use InvalidArgumentException;

final readonly class DurationCalculator
{
    private const int MINUTES_PER_DAY = 1440;

    public function __construct(private int $maxDurationMinutes) {}

    public function calculateMinutes(string $startedAt, string $endedAt, bool $endsNextDay): int
    {
        $startMinutes = $this->parseTimeToMinutes($startedAt);
        $endMinutes = $this->parseTimeToMinutes($endedAt);

        if ($endsNextDay) {
            $duration = (self::MINUTES_PER_DAY - $startMinutes) + $endMinutes;
        } else {
            if ($endMinutes <= $startMinutes) {
                throw new InvalidArgumentException('Godzina zakończenia musi być późniejsza niż godzina rozpoczęcia (chyba że zaznaczono zakończenie następnego dnia).');
            }
            $duration = $endMinutes - $startMinutes;
        }

        if ($duration <= 0 || $duration > $this->maxDurationMinutes) {
            throw new InvalidArgumentException(sprintf('Czas trwania sprzątania musi mieścić się w przedziale od 1 do %d minut.', $this->maxDurationMinutes));
        }

        return $duration;
    }

    public static function formatMinutes(int $totalMinutes): string
    {
        $hours = intdiv($totalMinutes, 60);
        $minutes = $totalMinutes % 60;
        return sprintf('%dh %02dm', $hours, $minutes);
    }

    private function parseTimeToMinutes(string $time): int
    {
        if (preg_match('/^(\d{2}):(\d{2})(?::\d{2})?$/', trim($time), $matches) !== 1) {
            throw new InvalidArgumentException('Nieprawidłowy format godziny (oczekiwano HH:MM).');
        }

        $hours = (int) $matches[1];
        $minutes = (int) $matches[2];
        if ($hours < 0 || $hours > 23 || $minutes < 0 || $minutes > 59) {
            throw new InvalidArgumentException('Podano nieprawidłową godzinę.');
        }

        return ($hours * 60) + $minutes;
    }
}
