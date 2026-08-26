<?php

declare(strict_types=1);

namespace Modules\Employee\Policies;

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\ValueObjects\ScheduleWeek;
use Modules\Employee\Enums\ScheduleStatus;
use Modules\Employee\Models\Schedule;

/**
 * The record-level nuance a flat ability floor can't express on its
 * own: a draft week is invisible below manager (not merely 403'd — the
 * index query itself filters drafts out for anyone failing this check,
 * see ScheduleController::index()); a week whose end date has passed is
 * editable by admin+ only; unpublishing is manager+, same floor as
 * every other write here. Same shape as FuelVolumeEntryPolicy — every
 * method leads with the flat ability check, hasAtLeast() only for the
 * extra nuance an ability alone can't express.
 */
final class SchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-schedule');
    }

    public function view(User $user, Schedule $schedule): bool
    {
        if (! $user->can('view-schedule')) {
            return false;
        }

        return $schedule->status !== ScheduleStatus::Draft || $user->hasAtLeast(Role::Manager);
    }

    public function create(User $user): bool
    {
        return $user->can('manage-schedule');
    }

    public function update(User $user, Schedule $schedule): bool
    {
        if (! $user->can('manage-schedule')) {
            return false;
        }

        if ($this->hasEnded($schedule) && ! $user->hasAtLeast(Role::Admin)) {
            return false;
        }

        return true;
    }

    public function delete(User $user, Schedule $schedule): bool
    {
        return $user->can('delete-schedule');
    }

    public function publish(User $user, Schedule $schedule): bool
    {
        return $this->update($user, $schedule);
    }

    /**
     * Manager+, same as create/edit/publish — spelled out on its own
     * rather than delegating to update(), since the brief calls this
     * out explicitly and unpublishing a past week is a meaningfully
     * different action from editing one (it un-does a decision, rather
     * than correcting a record) even though the floor happens to match.
     */
    public function unpublish(User $user, Schedule $schedule): bool
    {
        return $user->can('manage-schedule');
    }

    public function copyFrom(User $user, Schedule $schedule): bool
    {
        return $this->update($user, $schedule);
    }

    public function restore(User $user, Schedule $schedule): bool
    {
        return $user->can('view-deleted-records');
    }

    private function hasEnded(Schedule $schedule): bool
    {
        return ScheduleWeek::for($schedule->week_start_date)->endDate()->endOfDay()->isPast();
    }
}
