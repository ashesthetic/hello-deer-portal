<?php

declare(strict_types=1);

namespace Modules\Core\ValueObjects;

use Carbon\CarbonImmutable;

/**
 * An inclusive date range, used for report filters and the like across
 * modules. Deliberately dumb — no business-day semantics; that's
 * BusinessDay's job.
 */
final class DateRange
{
    public readonly CarbonImmutable $start;

    public readonly CarbonImmutable $end;

    public function __construct(CarbonImmutable $start, CarbonImmutable $end)
    {
        if ($start->greaterThan($end)) {
            throw new \InvalidArgumentException('DateRange start must not be after end.');
        }

        $this->start = $start->startOfDay();
        $this->end = $end->endOfDay();
    }

    public static function forDay(CarbonImmutable $day): self
    {
        return new self($day, $day);
    }

    public function contains(CarbonImmutable $date): bool
    {
        return $date->betweenIncluded($this->start, $this->end);
    }

    public function days(): int
    {
        return (int) $this->start->diffInDays($this->end) + 1;
    }
}
