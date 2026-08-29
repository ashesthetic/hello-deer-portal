<?php

declare(strict_types=1);

namespace Modules\Paystubs\ValueObjects;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Semi-monthly pay period identity — pure calendar arithmetic, no
 * database, no config lookup, no "now". Every method is a deterministic
 * function of an input date; there is nothing here for AppDate to
 * intercept (no bare ->format(), no today()), so this class
 * deliberately doesn't depend on it, the same "deliberately dumb"
 * posture Modules\Core\ValueObjects\DateRange takes.
 *
 * The schedule this encodes (see docs/payroll/legacy-findings.md §5 and
 * docs/payroll/phase-1-plan.md):
 *   - Pay date the 22nd of month M -> period is the 1st-15th of month M.
 *   - Pay date the 7th of month M -> period is the 16th-end of month M-1.
 *
 * Deliberately stricter than the two legacy sources it was extracted
 * from: a pay date that is neither the 7th nor the 22nd throws, rather
 * than falling back to a day<=15/>15 guess the way
 * hello-deer-panel/app/public's EmployeeController does (see findings
 * §5) — this app never generates a pay date other than the 7th/22nd, so
 * a caller passing anything else has a bug worth surfacing immediately,
 * not a case worth silently guessing through.
 *
 * periodNumber (1-24) is derived here from the pay date's own calendar
 * position, not a persisted incrementing counter the way Source B's
 * `payroll_records.period_number` is — that counter is what let its
 * period_number and pay_date drift out of sync in the real data (see
 * findings §5); computing it from the date instead makes that class of
 * bug structurally impossible.
 */
final class PayPeriod
{
    /**
     * Semi-monthly, fixed — this is a payroll-frequency constant of
     * this business, not something CRA hands out per tax year the way
     * the rate-table constants are, so it lives here rather than on
     * PayrollRateTable. Modules\Paystubs\Services\PayrollCalculator
     * uses this same constant for annualizing/de-annualizing, so
     * there's exactly one "24" in the codebase, not two that could
     * silently drift apart.
     */
    public const int PERIODS_PER_YEAR = 24;

    private function __construct(
        public readonly CarbonImmutable $payDate,
        public readonly CarbonImmutable $periodStart,
        public readonly CarbonImmutable $periodEnd,
        public readonly int $taxYear,
        public readonly int $periodNumber,
    ) {}

    /**
     * The pay period a given pay date belongs to. $payDate's calendar
     * year (not the period's) is the tax year, confirmed against
     * Source B's own behaviour (routes/payroll.js:119) — a 7 Jan pay
     * date covering the previous December is that later year's
     * paystub.
     */
    public static function payDateToPeriod(CarbonImmutable $payDate): self
    {
        $payDate = $payDate->startOfDay();
        $day = (int) $payDate->day;

        if ($day === 22) {
            $periodStart = $payDate->startOfMonth();
            $periodEnd = $payDate->setDay(15);
        } elseif ($day === 7) {
            $previousMonth = $payDate->subMonth();
            $periodStart = $previousMonth->setDay(16);
            $periodEnd = $previousMonth->endOfMonth()->startOfDay();
        } else {
            throw new InvalidArgumentException(
                "Pay date {$payDate->toDateString()} is neither the 7th nor the 22nd of its month — ".
                'this schedule has no other pay dates.'
            );
        }

        return new self(
            payDate: $payDate,
            periodStart: $periodStart,
            periodEnd: $periodEnd,
            taxYear: (int) $payDate->year,
            periodNumber: self::periodNumberFor($payDate),
        );
    }

    /**
     * The inverse of payDateToPeriod(): given the first day of a
     * period (the 1st or the 16th of some month), the pay date that
     * covers it. A period starting the 16th is paid the 7th of the
     * *following* month, so this crosses a month (and, in December, a
     * year) boundary the same way payDateToPeriod() does in reverse.
     */
    public static function periodToPayDate(CarbonImmutable $periodStart): CarbonImmutable
    {
        $periodStart = $periodStart->startOfDay();
        $day = (int) $periodStart->day;

        if ($day === 1) {
            return $periodStart->setDay(22);
        }

        if ($day === 16) {
            return $periodStart->addMonth()->setDay(7);
        }

        throw new InvalidArgumentException(
            "Period start {$periodStart->toDateString()} is neither the 1st nor the 16th of its month — ".
            'this schedule has no other period starts.'
        );
    }

    /**
     * Every pay date (7th and 22nd of each month) from $start through
     * $end, inclusive of both ends, in chronological order. Walks
     * month-by-month rather than day-by-day — cheap regardless of how
     * wide the range is, and immune to month-length differences since
     * it never depends on how many days a given month has.
     *
     * @return \Generator<int, CarbonImmutable>
     */
    public static function payDatesBetween(CarbonImmutable $start, CarbonImmutable $end): \Generator
    {
        $start = $start->startOfDay();
        $end = $end->startOfDay();

        if ($start->greaterThan($end)) {
            return;
        }

        $monthCursor = $start->startOfMonth();

        while ($monthCursor->lessThanOrEqualTo($end)) {
            foreach ([7, 22] as $day) {
                $candidate = $monthCursor->setDay($day);

                if ($candidate->betweenIncluded($start, $end)) {
                    yield $candidate;
                }
            }

            $monthCursor = $monthCursor->addMonth();
        }
    }

    public function equals(self $other): bool
    {
        return $this->payDate->isSameDay($other->payDate);
    }

    /**
     * month is the pay date's own month (1-12); a period number pairs
     * (7th, 22nd) of the same calendar month as (2n-1, 2n) — Jan 7/22
     * are periods 1/2, ..., Dec 7/22 are periods 23/24. This only ever
     * runs on an already-validated 7th/22nd pay date.
     */
    private static function periodNumberFor(CarbonImmutable $payDate): int
    {
        $month = (int) $payDate->month;
        $isSecondHalf = (int) $payDate->day === 22;

        return ($month - 1) * 2 + ($isSecondHalf ? 2 : 1);
    }
}
