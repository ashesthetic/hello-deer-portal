<?php

declare(strict_types=1);

namespace Modules\WorkHours\Contracts;

use Carbon\CarbonImmutable;

/**
 * The published seam Modules\Paystubs depends on for "how many minutes
 * did this employee work in this pay period" — never WorkHour's own
 * model or query builder directly, per docs/adr/0001-module-boundaries.md.
 * The first contract this module publishes (WorkHoursServiceProvider
 * previously bound nothing).
 *
 * Overnight-shift attribution needs no special handling anywhere in
 * this contract or its implementation: a WorkHour row's own work_date
 * already encodes "belongs to its start date" upstream, at push time
 * (Modules\Employee\Contracts\ScheduleHoursReader's own docblock) — a
 * plain whereBetween('work_date', [periodStart, periodEnd]) is
 * correct on its own. Proven for the boundary case explicitly in
 * modules/WorkHours/tests/Feature/PaystubHoursRepositoryTest.php (a
 * shift starting the 15th at 10pm and ending the 16th at 6am belongs
 * entirely to the 1st-15th period, not split or double-counted).
 */
interface PaystubHoursReader
{
    /**
     * Sum of worked_minutes across every WorkHour row (any source,
     * adjusted or not) for $userId with work_date between $periodStart
     * and $periodEnd, inclusive of both ends. Zero, not null, when
     * nothing is found — the caller (Modules\Paystubs) is what decides
     * whether a zero-hours employee is an exclusion, not this contract.
     */
    public function totalWorkedMinutesForUserBetween(
        int $userId,
        CarbonImmutable $periodStart,
        CarbonImmutable $periodEnd,
    ): int;

    /**
     * Every distinct user_id with at least one WorkHour row (any
     * source) between $periodStart and $periodEnd, inclusive — the
     * candidate set a paystub generation run starts from before
     * cross-referencing against Modules\Users\Contracts\
     * ActiveEmployeeReader's own "currently active" list. Order is not
     * guaranteed.
     *
     * @return list<int>
     */
    public function userIdsWithHoursBetween(CarbonImmutable $periodStart, CarbonImmutable $periodEnd): array;

    /**
     * Provenance rows for $userId's worked minutes in the period —
     * exactly what Modules\Paystubs\Models\PaystubHourSource snapshots
     * at generation time (see that table's own migration for why it's
     * a snapshot, not a live join). Empty when nothing is found.
     *
     * @return list<array{work_hour_id: int, work_date: string, worked_minutes: int}>
     */
    public function sourceRowsForUserBetween(
        int $userId,
        CarbonImmutable $periodStart,
        CarbonImmutable $periodEnd,
    ): array;
}
