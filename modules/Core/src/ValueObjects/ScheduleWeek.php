<?php

declare(strict_types=1);

namespace Modules\Core\ValueObjects;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Modules\Core\Support\AppDate;

/**
 * A Monday-anchored calendar week — the unit Modules\Employee\Models\
 * Schedule keys off, per .claude/rules/datetime.md's "a week is
 * identified by its Monday date" convention. Deliberately not a
 * BusinessDay: a schedule week is a plain calendar concept (Monday
 * through Sunday), not a shift/business-day boundary — construct one
 * through here, never by hand-rolling Monday math with
 * ->startOfWeek()/->subDays() at a call site.
 *
 * ISO week numbering is deliberately avoided everywhere in this class —
 * it disagrees with itself at year boundaries (the last days of
 * December can belong to "week 1" of the following ISO year), a
 * reliable source of off-by-one bugs. The Monday date is the only
 * identity this class ever exposes; a label is always derived from it.
 */
final class ScheduleWeek
{
    /**
     * @var list<CarbonImmutable>
     */
    private readonly array $days;

    private function __construct(
        public readonly CarbonImmutable $startDate,
    ) {
        $days = [];

        for ($i = 0; $i < 7; $i++) {
            $days[] = $startDate->addDays($i);
        }

        $this->days = $days;
    }

    /**
     * Snaps $date to that date's own Monday — a date already on a
     * Monday returns itself (as day 0 of the resulting week), any other
     * day snaps backward to the Monday that started its week.
     */
    public static function for(DateTimeInterface|string $date): self
    {
        $local = $date instanceof DateTimeInterface
            ? CarbonImmutable::instance($date)->setTimezone(config('core.timezone'))
            : CarbonImmutable::parse($date, config('core.timezone'));

        return new self($local->startOfWeek(CarbonImmutable::MONDAY)->startOfDay());
    }

    /**
     * The week containing "now", in config('core.timezone').
     */
    public static function current(): self
    {
        return self::for(AppDate::today());
    }

    /**
     * The selectable window a week picker offers: the current week plus
     * config('schedule.weeks_ahead') more, oldest first.
     *
     * @return list<self>
     */
    public static function selectableWindow(): array
    {
        $weeksAhead = (int) config('schedule.weeks_ahead', 5);

        $window = [];
        $week = self::current();

        for ($i = 0; $i <= $weeksAhead; $i++) {
            $window[] = $week;
            $week = $week->next();
        }

        return $window;
    }

    /**
     * The seven dates in this week, Monday through Sunday, in order.
     *
     * @return list<CarbonImmutable>
     */
    public function days(): array
    {
        return $this->days;
    }

    /**
     * The same seven dates, paired with a short weekday label and
     * whether each one is today — the shape a week-picker/editor table
     * header renders directly.
     *
     * @return list<array{date: CarbonImmutable, label: string, isToday: bool}>
     */
    public function daysWithLabels(): array
    {
        $today = AppDate::today();

        return array_map(
            static fn (CarbonImmutable $date): array => [
                'date' => $date,
                'label' => AppDate::weekdayShort($date),
                'isToday' => $date->isSameDay($today),
            ],
            $this->days,
        );
    }

    public function endDate(): CarbonImmutable
    {
        return $this->days[6];
    }

    /**
     * "Mon 24 Aug – Sun 30 Aug 2026" — always spells out both ends in
     * full (unlike AppDate::dateRange()'s collapsing behaviour) since a
     * week is always exactly seven days and always worth naming
     * unambiguously in a picker.
     */
    public function label(): string
    {
        return $this->startDate->format('D j M').' – '.$this->endDate()->format('D j M Y');
    }

    public function next(): self
    {
        return self::for($this->startDate->addWeek());
    }

    public function previous(): self
    {
        return self::for($this->startDate->subWeek());
    }

    public function equals(self $other): bool
    {
        return $this->startDate->isSameDay($other->startDate);
    }

    /**
     * True if $date falls within this week (Monday through Sunday,
     * inclusive both ends).
     */
    public function contains(DateTimeInterface|string $date): bool
    {
        $local = $date instanceof DateTimeInterface
            ? CarbonImmutable::instance($date)->setTimezone(config('core.timezone'))
            : CarbonImmutable::parse($date, config('core.timezone'));

        return $local->greaterThanOrEqualTo($this->startDate) && $local->lessThanOrEqualTo($this->endDate()->endOfDay());
    }

    public function __toString(): string
    {
        return $this->label();
    }
}
