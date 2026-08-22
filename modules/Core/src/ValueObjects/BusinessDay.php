<?php

declare(strict_types=1);

namespace Modules\Core\ValueObjects;

use Carbon\CarbonImmutable;

/**
 * A shift/business day — NOT the same thing as a calendar day. A gas
 * station's "day" might run 05:00-to-05:00 rather than midnight-to-
 * midnight, so a 2am transaction belongs to the *previous* calendar
 * date's business day. Entry (future module) will key its shift/sales
 * records off this, not off Carbon::today() (check-dates-ignore: doc
 * example of what NOT to do, not real usage). Always build one through
 * Modules\Core\Services\BusinessDayResolver — never construct the
 * cutover math by hand in a module.
 */
final class BusinessDay
{
    public function __construct(
        public readonly CarbonImmutable $date,
        private readonly CarbonImmutable $startsAt,
        private readonly CarbonImmutable $endsAt,
    ) {}

    /**
     * The instant this business day begins (inclusive), in app timezone.
     */
    public function startsAt(): CarbonImmutable
    {
        return $this->startsAt;
    }

    /**
     * The instant this business day ends (exclusive) — i.e. the start of
     * the next business day.
     */
    public function endsAt(): CarbonImmutable
    {
        return $this->endsAt;
    }

    public function contains(CarbonImmutable $instant): bool
    {
        return $instant->greaterThanOrEqualTo($this->startsAt) && $instant->lessThan($this->endsAt);
    }

    public function equals(self $other): bool
    {
        return $this->date->isSameDay($other->date);
    }

    public function label(): string
    {
        return $this->date->toDateString();
    }

    public function __toString(): string
    {
        return $this->label();
    }
}
