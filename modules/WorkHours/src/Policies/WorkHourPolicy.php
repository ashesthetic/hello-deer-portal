<?php

declare(strict_types=1);

namespace Modules\WorkHours\Policies;

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\Support\AppDate;
use Modules\WorkHours\Models\WorkHour;

/**
 * The record-level nuance a flat ability floor can't express on its
 * own — everything else about this module (view/manage/delete) is a
 * plain Role floor in config/work-hours.php. Same shape as
 * Modules\FuelVolume\Policies\FuelVolumeEntryPolicy, the precedent this
 * is copied from. A trashed row is read-only — no edit, no re-delete,
 * restore only.
 *
 * The push override permission deliberately isn't here —
 * "override-work-hours" has no single WorkHour record to check against
 * (a push touches many rows at once), so it stays a plain config
 * ability, checked directly, rather than a Policy method with no real
 * subject.
 */
final class WorkHourPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-work-hours');
    }

    public function view(User $user, WorkHour $workHour): bool
    {
        return $user->can('view-work-hours');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-work-hours');
    }

    /**
     * Two gates, in order: the flat manage-work-hours floor, then the
     * lock window (a row older than lock_after_days is admin+ only,
     * regardless of who created or last adjusted it).
     */
    public function update(User $user, WorkHour $workHour): bool
    {
        if (! $user->can('manage-work-hours') || $workHour->trashed()) {
            return false;
        }

        if ($this->isLocked($workHour) && ! $user->hasAtLeast(Role::Admin)) {
            return false;
        }

        return true;
    }

    public function delete(User $user, WorkHour $workHour): bool
    {
        return $user->can('delete-work-hours') && ! $workHour->trashed();
    }

    public function restore(User $user, WorkHour $workHour): bool
    {
        return $user->can('view-deleted-records');
    }

    /**
     * work_date is a plain calendar date, not a business_date (see this
     * table's own migration docblock) — compared against a plain
     * AppDate::today(), never BusinessDayResolver's business-day-
     * resolved "today", for the same reason.
     */
    private function isLocked(WorkHour $workHour): bool
    {
        $lockAfterDays = (int) config('work-hours.lock_after_days');

        return $workHour->work_date->diffInDays(AppDate::today()) > $lockAfterDays;
    }
}
