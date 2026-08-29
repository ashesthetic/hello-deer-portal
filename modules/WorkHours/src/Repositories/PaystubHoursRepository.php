<?php

declare(strict_types=1);

namespace Modules\WorkHours\Repositories;

use Carbon\CarbonImmutable;
use Modules\WorkHours\Contracts\PaystubHoursReader;
use Modules\WorkHours\Models\WorkHour;

final class PaystubHoursRepository implements PaystubHoursReader
{
    public function totalWorkedMinutesForUserBetween(
        int $userId,
        CarbonImmutable $periodStart,
        CarbonImmutable $periodEnd,
    ): int {
        return (int) WorkHour::query()
            ->where('user_id', $userId)
            ->whereBetween('work_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->sum('worked_minutes');
    }

    public function userIdsWithHoursBetween(CarbonImmutable $periodStart, CarbonImmutable $periodEnd): array
    {
        return WorkHour::query()
            ->whereBetween('work_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->distinct()
            ->pluck('user_id')
            ->all();
    }

    public function sourceRowsForUserBetween(
        int $userId,
        CarbonImmutable $periodStart,
        CarbonImmutable $periodEnd,
    ): array {
        return WorkHour::query()
            ->where('user_id', $userId)
            ->whereBetween('work_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->get(['id', 'work_date', 'worked_minutes'])
            ->map(fn (WorkHour $row): array => [
                'work_hour_id' => $row->id,
                'work_date' => $row->work_date->toDateString(),
                'worked_minutes' => $row->worked_minutes->minutes(),
            ])
            ->all();
    }
}
