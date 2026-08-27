<?php

declare(strict_types=1);

namespace Modules\WorkHours\Services;

use Illuminate\Support\Facades\Auth;
use Modules\Core\Services\Service;
use Modules\WorkHours\Enums\WorkHourSource;
use Modules\WorkHours\Models\WorkHour;

/**
 * Direct create/update/delete for a hand-entered or hand-corrected row —
 * never called from the schedule push (WorkHoursPushService owns that
 * path entirely, including its own writes to worked_minutes/source/
 * schedule_id). Every update that reaches this service is therefore, by
 * construction, "not from a push" — the brief's own condition for
 * stamping adjusted_at.
 */
final class WorkHoursService extends Service
{
    /**
     * @param  array<string, mixed>  $attributes  validated: user_id, work_date, worked_minutes, notes
     */
    public function create(array $attributes): WorkHour
    {
        $actorId = Auth::id();

        return WorkHour::query()->create([
            ...$attributes,
            'source' => WorkHourSource::Manual,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes  validated: user_id, work_date, worked_minutes, notes
     */
    public function update(WorkHour $workHour, array $attributes): WorkHour
    {
        $actorId = Auth::id();

        $incomingMinutes = $attributes['worked_minutes'] ?? null;
        $changingMinutes = $incomingMinutes !== null && (int) $incomingMinutes !== $workHour->worked_minutes->minutes();

        if ($changingMinutes) {
            $attributes['adjusted_at'] = now();
            $attributes['adjusted_by'] = $actorId;
        }

        $workHour->update([...$attributes, 'updated_by' => $actorId]);

        return $workHour->refresh();
    }

    public function delete(WorkHour $workHour, string $reason): void
    {
        $workHour->deleteWithReason($reason);
    }
}
