<?php

declare(strict_types=1);

namespace Modules\Employee\Repositories;

use Modules\Employee\Contracts\ScheduleHoursReader;
use Modules\Employee\DTOs\ScheduleWindow;
use Modules\Employee\Enums\ScheduleStatus;
use Modules\Employee\Models\Schedule;
use Modules\Employee\Models\ScheduleShift;

final class ScheduleHoursRepository implements ScheduleHoursReader
{
    public function scheduleWindow(int $scheduleId): ?ScheduleWindow
    {
        $schedule = Schedule::query()->find($scheduleId);

        if ($schedule === null) {
            return null;
        }

        return new ScheduleWindow(
            isPublished: $schedule->status === ScheduleStatus::Published,
            weekStartDate: $schedule->week_start_date->toDateString(),
        );
    }

    /**
     * @param  list<array{user_id: int, date: string}>  $pairs
     * @return array<string, int>
     */
    public function scheduledMinutesFor(int $scheduleId, array $pairs): array
    {
        if ($pairs === []) {
            return [];
        }

        // The set of requested pairs, not just the flattened user-id and
        // date lists — whereIn() on each dimension independently would
        // match a cartesian product (e.g. a real shift for user A on
        // date Y would wrongly surface here if only user A's other date
        // and date Y's other user were requested, even though the pair
        // (A, Y) itself was never asked for). $requested filters that
        // false-match back out below.
        $requested = [];
        $userIds = [];
        $dates = [];

        foreach ($pairs as $pair) {
            $key = "{$pair['user_id']}:{$pair['date']}";
            $requested[$key] = true;
            $userIds[$pair['user_id']] = true;
            $dates[$pair['date']] = true;
        }

        $shifts = ScheduleShift::query()
            ->where('schedule_id', $scheduleId)
            ->whereIn('user_id', array_keys($userIds))
            ->whereIn('shift_date', array_keys($dates))
            ->get();

        $totals = [];

        foreach ($shifts as $shift) {
            $key = "{$shift->user_id}:{$shift->shift_date->toDateString()}";

            if (! isset($requested[$key])) {
                continue;
            }

            $totals[$key] = ($totals[$key] ?? 0) + $shift->durationMinutes();
        }

        return $totals;
    }
}
