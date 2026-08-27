<?php

declare(strict_types=1);

namespace Modules\Core\ValueObjects;

use Modules\Core\Support\AppDate;

/**
 * A span of time in whole minutes, stored as a plain integer — never a
 * float. See .claude/rules/quantities.md for the broader pattern this
 * follows (Money/FuelVolume/FuelPrice), and modules/WorkHours for the
 * worked example: worked_minutes/scheduled_minutes columns, cast via
 * Modules\Core\Casts\DurationCast.
 *
 * Unlike FuelVolume/FuelPrice, this has no ScaledXxx parsing trait and
 * no fromHours() factory: minutes is the exact, lossless unit (a whole
 * number already), while hours is a *display* format that's genuinely
 * lossy for anything not a multiple of 6 minutes (8:31 is not a clean
 * 2-decimal hours value). Resolving a human-typed "8:30"/"8.5" into an
 * exact minute count is therefore a form/validation concern (see
 * modules/WorkHours's duration input handling), not something this
 * value object or its cast attempts — by the time a Duration exists,
 * the minute count is already exact.
 */
final class Duration
{
    private function __construct(private readonly int $minutes) {}

    public static function fromMinutes(int $minutes): self
    {
        return new self($minutes);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function minutes(): int
    {
        return $this->minutes;
    }

    public function add(self $other): self
    {
        return new self($this->minutes + $other->minutes);
    }

    public function subtract(self $other): self
    {
        return new self($this->minutes - $other->minutes);
    }

    public function isZero(): bool
    {
        return $this->minutes === 0;
    }

    /**
     * "8h 30m" — delegates to the existing AppDate::duration(), the one
     * function that already owns this format.
     */
    public function format(): string
    {
        return AppDate::duration($this->minutes);
    }

    /**
     * "8.50" — decimal hours to 2 places, for a totals column/index
     * where a compact sortable-looking number reads better than "8h
     * 30m". Rounds to the nearest hundredth of an hour via exact
     * integer round-half-up arithmetic (minutes * 5 / 3, scaled) —
     * never a native float division, even though the result is
     * necessarily a rounded display value for any minute count not a
     * multiple of 6 (see this class's own docblock).
     */
    public function formatDecimal(): string
    {
        $hundredths = intdiv(10 * $this->minutes + 3, 6);

        return sprintf('%d.%02d', intdiv($hundredths, 100), $hundredths % 100);
    }

    public function __toString(): string
    {
        return $this->format();
    }
}
