<?php

declare(strict_types=1);

namespace Modules\Employee\Services;

use Illuminate\Support\Carbon;
use Modules\Core\Support\AppDate;
use Modules\Core\ValueObjects\ScheduleWeek;
use Modules\Employee\DTOs\ScheduleValidationIssue;
use Modules\Employee\DTOs\ScheduleValidationResult;
use Modules\Employee\Models\Schedule;
use Modules\Employee\Models\ScheduleShift;
use Modules\Employee\Support\ScheduleTime;
use Modules\Users\Contracts\ActiveEmployeeReader;

/**
 * Validates a whole batch of shift rows being saved onto one Schedule —
 * called by ScheduleService::saveShifts() before anything is written,
 * and by ScheduleService::publish() (a week with hard errors can never
 * be published — see that method).
 *
 * Hard errors block the save; soft warnings never do. Both are always
 * computed and returned together.
 *
 * checkOverlaps() is the most elaborate check in this whole module, but
 * — as of a later, explicit product decision reversing the original
 * one — a *warning*, not a hard error: a real store legitimately has
 * cases where the same employee is scheduled twice over the same
 * window (covering two roles, a deliberate handoff overlap), and a
 * hard block made those impossible to save at all. It queries by
 * employee and a real date *range*, never by schedule_id — specifically
 * so a Sunday-overnight shift on THIS week is visible to the overlap
 * check for NEXT week's Monday shift, and so an overnight shift's own
 * end (which falls on the day AFTER shift_date) is checked against
 * same-day shifts on that following day. A same-day-only or
 * same-schedule-only check would silently miss both — that part of the
 * reasoning is unchanged by the error-to-warning move, only what
 * happens once an overlap is found is different now.
 *
 * @phpstan-type ScheduleShiftRow array{id: int|null, user_id: int, shift_date: string, starts_at: string, ends_at: string, notes: string|null}
 */
final class ScheduleValidator
{
    private const SHORT_REST_MINUTES = 8 * 60;

    public function __construct(
        private readonly ActiveEmployeeReader $employees,
    ) {}

    /**
     * $shifts accepts any iterable (a plain array or a Collection) —
     * deliberately not typed as Collection<int, ScheduleShiftRow>
     * specifically: Illuminate\Support\Collection's TValue template
     * isn't covariant, which makes PHPStan reject even a
     * provably-identical array-shape passed through a second method
     * parameter (see https://phpstan.org/blog/whats-up-with-template-covariant).
     * iterable's generic doesn't have that restriction.
     *
     * @param  iterable<int, ScheduleShiftRow>  $shifts
     */
    public function validate(Schedule $schedule, iterable $shifts): ScheduleValidationResult
    {
        $week = ScheduleWeek::for($schedule->week_start_date);

        $errors = [];
        $validRows = [];

        foreach ($shifts as $row) {
            $startsAt = ScheduleTime::normalize($row['starts_at']);
            $endsAt = ScheduleTime::normalize($row['ends_at']);

            if ($startsAt === null || $endsAt === null) {
                $errors[] = new ScheduleValidationIssue(
                    'Enter a valid start and end time.',
                    $row['user_id'],
                    $row['shift_date'],
                );

                continue;
            }

            $row = [...$row, 'starts_at' => $startsAt, 'ends_at' => $endsAt];

            if (! $week->contains($row['shift_date'])) {
                $errors[] = new ScheduleValidationIssue(
                    "Shift date {$row['shift_date']} falls outside this schedule's week ({$week->label()}).",
                    $row['user_id'],
                    $row['shift_date'],
                );

                continue;
            }

            $maxMinutes = (int) config('schedule.max_shift_minutes', 960);
            $shift = new ScheduleShift($row);

            if ($shift->durationMinutes() > $maxMinutes) {
                $errors[] = new ScheduleValidationIssue(
                    'Shift is longer than the maximum of '.AppDate::duration($maxMinutes).' allowed.',
                    $row['user_id'],
                    $row['shift_date'],
                );

                continue;
            }

            $validRows[] = $row;
        }

        $warnings = [
            ...$this->checkOverlaps($schedule, $validRows),
            ...$this->checkDailyOvertime($validRows),
            ...$this->checkWeeklyOvertime($validRows),
            ...$this->checkDstCrossing($validRows),
            ...$this->checkEmptyDays($week, $validRows),
            ...$this->checkZeroHourEmployees($validRows),
            ...$this->checkShortRestGaps($schedule, $validRows),
        ];

        return new ScheduleValidationResult($errors, $warnings);
    }

    /**
     * @param  list<array{id: int|null, user_id: int, shift_date: string, starts_at: string, ends_at: string, notes: string|null}>  $rows
     * @return list<ScheduleValidationIssue>
     */
    private function checkOverlaps(Schedule $schedule, array $rows): array
    {
        $issues = [];

        foreach (collect($rows)->groupBy('user_id') as $userId => $employeeRows) {
            $employeeRows = $employeeRows->values();
            $dates = $employeeRows->pluck('shift_date');

            // A shift is capped at max_shift_minutes (<=24h), so the day
            // before and the day after any candidate shift is the
            // entire universe of *other* shifts that could physically
            // overlap it — the brief's own "checking the previous day
            // and the following day" instruction, generalized to a
            // whole batch at once rather than one shift at a time.
            $windowStart = Carbon::parse((string) $dates->min())->subDay()->toDateString();
            $windowEnd = Carbon::parse((string) $dates->max())->addDay()->toDateString();

            // Excludes this schedule's own rows: they're being
            // wholesale replaced by $rows in the same save, not
            // "other" — but a shift on a DIFFERENT schedule (any other
            // week) for the same employee, within the window, is real
            // and persisted, and must be checked against regardless of
            // which schedule it belongs to. This is the query-by-
            // employee-and-date-range-not-by-schedule the brief asks
            // for.
            $persisted = ScheduleShift::query()
                ->where('user_id', $userId)
                ->where('schedule_id', '!=', $schedule->id)
                ->whereBetween('shift_date', [$windowStart, $windowEnd])
                ->get()
                ->map(fn (ScheduleShift $s): array => [
                    'source' => 'db',
                    'shift_date' => $s->shift_date->toDateString(),
                    'starts_at' => $s->starts_at,
                    'ends_at' => $s->ends_at,
                ]);

            $batch = $employeeRows->map(fn (array $row, int $index): array => [
                'source' => 'batch',
                'index' => $index,
                'shift_date' => $row['shift_date'],
                'starts_at' => $row['starts_at'],
                'ends_at' => $row['ends_at'],
            ]);

            $universe = $batch->concat($persisted)->map(fn (array $r): array => [
                ...$r,
                'start' => $this->instant($r['shift_date'], $r['starts_at']),
                'end' => $this->instant($r['shift_date'], $r['ends_at'], $this->crossesMidnight($r['starts_at'], $r['ends_at'])),
            ]);

            // Every batch row (a shift actually being saved) is checked
            // against every OTHER row in the combined universe — batch
            // siblings (two new/edited shifts for this employee that
            // conflict with each other) and persisted rows on adjacent
            // schedules both.
            foreach ($universe->where('source', 'batch') as $candidate) {
                foreach ($universe as $other) {
                    if ($other['source'] === 'batch' && $other['index'] === $candidate['index']) {
                        continue;
                    }

                    // Strict less-than both directions — two shifts that
                    // only touch at the exact boundary (one ends exactly
                    // when the other starts) are fine, per the brief.
                    if ($candidate['start']->lt($other['end']) && $other['start']->lt($candidate['end'])) {
                        $issues[] = new ScheduleValidationIssue(
                            "Overlapping shift for this employee on {$candidate['shift_date']}.",
                            (int) $userId,
                            $candidate['shift_date'],
                        );

                        continue 2; // one issue per candidate row is enough
                    }
                }
            }
        }

        return $issues;
    }

    /**
     * @param  list<array{user_id: int, shift_date: string, starts_at: string, ends_at: string}>  $rows
     * @return list<ScheduleValidationIssue>
     */
    private function checkDailyOvertime(array $rows): array
    {
        $threshold = (int) config('schedule.overtime.daily_minutes', 480);
        $issues = [];

        foreach (collect($rows)->groupBy(fn (array $r) => $r['user_id'].'|'.$r['shift_date']) as $key => $dayRows) {
            [$userId, $date] = explode('|', (string) $key, 2);
            $totalMinutes = $dayRows->sum(fn (array $r): int => (new ScheduleShift($r))->durationMinutes());

            if ($totalMinutes > $threshold) {
                $issues[] = new ScheduleValidationIssue(
                    'Over '.AppDate::duration($threshold)." scheduled on {$date}.",
                    (int) $userId,
                    $date,
                );
            }
        }

        return $issues;
    }

    /**
     * @param  list<array{user_id: int, shift_date: string, starts_at: string, ends_at: string}>  $rows
     * @return list<ScheduleValidationIssue>
     */
    private function checkWeeklyOvertime(array $rows): array
    {
        $threshold = (int) config('schedule.overtime.weekly_minutes', 2640);
        $issues = [];

        foreach (collect($rows)->groupBy('user_id') as $userId => $employeeRows) {
            $totalMinutes = $employeeRows->sum(fn (array $r): int => (new ScheduleShift($r))->durationMinutes());

            if ($totalMinutes > $threshold) {
                $issues[] = new ScheduleValidationIssue(
                    'Over '.AppDate::duration($threshold).' scheduled this week.',
                    (int) $userId,
                );
            }
        }

        return $issues;
    }

    /**
     * "an overnight shift crossing a DST boundary, stating that clock
     * hours and elapsed hours differ that night." Alberta's DST
     * transitions land in the early-morning hours (~2am), which for an
     * overnight shift always falls on the day AFTER shift_date — so the
     * transition-day check is against shift_date + 1, not shift_date
     * itself.
     *
     * @param  list<array{user_id: int, shift_date: string, starts_at: string, ends_at: string}>  $rows
     * @return list<ScheduleValidationIssue>
     */
    private function checkDstCrossing(array $rows): array
    {
        $issues = [];

        foreach ($rows as $row) {
            $shift = new ScheduleShift($row);

            if (! $shift->crossesMidnight()) {
                continue;
            }

            $endDate = Carbon::parse($row['shift_date'])->addDay()->toDateString();

            if (! AppDate::isDstTransitionDay($endDate)) {
                continue;
            }

            $clockMinutes = $shift->durationMinutes();
            $elapsedMinutes = (int) $this->instant($row['shift_date'], $row['starts_at'])
                ->diffInMinutes($this->instant($row['shift_date'], $row['ends_at'], true));

            if ($clockMinutes === $elapsedMinutes) {
                continue;
            }

            $issues[] = new ScheduleValidationIssue(
                'This overnight shift crosses a daylight-saving change — clock hours ('
                    .AppDate::duration($clockMinutes).') and elapsed hours ('.AppDate::duration($elapsedMinutes).') differ.',
                $row['user_id'],
                $row['shift_date'],
            );
        }

        return $issues;
    }

    /**
     * @param  list<array{shift_date: string}>  $rows
     * @return list<ScheduleValidationIssue>
     */
    private function checkEmptyDays(ScheduleWeek $week, array $rows): array
    {
        $datesWithShifts = collect($rows)->pluck('shift_date')->unique();
        $issues = [];

        foreach ($week->days() as $day) {
            if (! $datesWithShifts->contains($day->toDateString())) {
                $issues[] = new ScheduleValidationIssue(
                    "No shifts scheduled on {$day->format('l, j M')}.",
                    null,
                    $day->toDateString(),
                );
            }
        }

        return $issues;
    }

    /**
     * @param  list<array{user_id: int}>  $rows
     * @return list<ScheduleValidationIssue>
     */
    private function checkZeroHourEmployees(array $rows): array
    {
        $scheduledUserIds = collect($rows)->pluck('user_id')->unique();
        $issues = [];

        foreach ($this->employees->active() as $employee) {
            if (! $scheduledUserIds->contains($employee->id)) {
                $issues[] = new ScheduleValidationIssue(
                    "{$employee->name} has no shifts scheduled this week.",
                    $employee->id,
                );
            }
        }

        return $issues;
    }

    /**
     * "less than eight hours between an employee's shift ending and
     * their next one starting" — checked across the same broadened,
     * cross-schedule window checkOverlaps() uses, so a shift near the
     * week's boundary is compared against the adjacent week's shifts
     * too, not just this batch in isolation. A negative gap (an actual
     * overlap) is skipped here — that's already a hard error above, not
     * a second warning on top of it.
     *
     * @param  list<array{user_id: int, shift_date: string, starts_at: string, ends_at: string}>  $rows
     * @return list<ScheduleValidationIssue>
     */
    private function checkShortRestGaps(Schedule $schedule, array $rows): array
    {
        $issues = [];

        foreach (collect($rows)->groupBy('user_id') as $userId => $employeeRows) {
            $dates = $employeeRows->pluck('shift_date');
            $windowStart = Carbon::parse((string) $dates->min())->subDay()->toDateString();
            $windowEnd = Carbon::parse((string) $dates->max())->addDay()->toDateString();

            $persisted = ScheduleShift::query()
                ->where('user_id', $userId)
                ->where('schedule_id', '!=', $schedule->id)
                ->whereBetween('shift_date', [$windowStart, $windowEnd])
                ->get()
                ->map(fn (ScheduleShift $s): array => [
                    'shift_date' => $s->shift_date->toDateString(),
                    'starts_at' => $s->starts_at,
                    'ends_at' => $s->ends_at,
                ]);

            $all = $employeeRows
                ->map(fn (array $r): array => ['shift_date' => $r['shift_date'], 'starts_at' => $r['starts_at'], 'ends_at' => $r['ends_at']])
                ->concat($persisted)
                ->map(fn (array $r): array => [
                    ...$r,
                    'start' => $this->instant($r['shift_date'], $r['starts_at']),
                    'end' => $this->instant($r['shift_date'], $r['ends_at'], $this->crossesMidnight($r['starts_at'], $r['ends_at'])),
                ])
                ->sortBy(fn (array $r) => $r['start']->timestamp)
                ->values();

            for ($i = 0; $i < $all->count() - 1; $i++) {
                $gapMinutes = (int) $all[$i]['end']->diffInMinutes($all[$i + 1]['start'], false);

                if ($gapMinutes >= 0 && $gapMinutes < self::SHORT_REST_MINUTES) {
                    $issues[] = new ScheduleValidationIssue(
                        'Less than 8 hours between shifts ending '.$all[$i]['end']->format('g:ia, D j M')
                            .' and starting '.$all[$i + 1]['start']->format('g:ia, D j M').'.',
                        (int) $userId,
                    );
                }
            }
        }

        return $issues;
    }

    private function crossesMidnight(string $startsAt, string $endsAt): bool
    {
        return $endsAt <= $startsAt;
    }

    private function instant(string $date, string $time, bool $addDay = false): Carbon
    {
        $instant = Carbon::parse("{$date} {$time}", config('core.timezone'));

        return $addDay ? $instant->addDay() : $instant;
    }
}
