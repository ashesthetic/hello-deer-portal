<?php

declare(strict_types=1);

namespace Modules\FuelVolume\Policies;

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\Services\BusinessDayResolver;
use Modules\FuelVolume\Enums\FuelVolumeEntryStatus;
use Modules\FuelVolume\Models\FuelVolumeEntry;

/**
 * The record-level nuance a flat ability floor can't express on its
 * own — everything else about this module (view/manage/delete) is a
 * plain Role floor in config/fuel-volume.php. This is the first Policy
 * class of its kind in the codebase: Daily Data's own equivalent
 * (DailyEntryController's docblock) deliberately has none, because it
 * dropped the lock-after-days rule entirely in its own Phase 0 — this
 * module keeps it, so there's real actor-vs-record logic to hold here.
 * A trashed entry is read-only — no edit, no re-delete, restore only —
 * same reasoning as Modules\Demo\Policies\DemoExpensePolicy.
 */
final class FuelVolumeEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-fuel-volume');
    }

    public function view(User $user, FuelVolumeEntry $fuelVolumeEntry): bool
    {
        return $user->can('view-fuel-volume');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-fuel-volume');
    }

    /**
     * Three gates, in order: the flat manage-fuel-volume floor, the
     * lock window (an entry older than lock_after_days is admin+ only,
     * regardless of who created it), and reopening a Complete entry
     * (manager+ only — staff can freely edit their own still-Draft
     * entry, but can't take a reconciled entry back out of Complete).
     */
    public function update(User $user, FuelVolumeEntry $fuelVolumeEntry): bool
    {
        if (! $user->can('manage-fuel-volume') || $fuelVolumeEntry->trashed()) {
            return false;
        }

        if ($this->isLocked($fuelVolumeEntry) && ! $user->hasAtLeast(Role::Admin)) {
            return false;
        }

        if ($fuelVolumeEntry->status === FuelVolumeEntryStatus::Complete && ! $user->hasAtLeast(Role::Manager)) {
            return false;
        }

        return true;
    }

    public function delete(User $user, FuelVolumeEntry $fuelVolumeEntry): bool
    {
        return $user->can('delete-fuel-volume') && ! $fuelVolumeEntry->trashed();
    }

    public function restore(User $user, FuelVolumeEntry $fuelVolumeEntry): bool
    {
        return $user->can('view-deleted-records');
    }

    /**
     * business_date is a plain calendar-day label (HasBusinessDate), not
     * a UTC instant — both sides of this diff are already local calendar
     * days, so no AppDate UTC<->Alberta range conversion applies here,
     * the same reasoning DailyEntryController's own month filter already
     * documents for this exact column.
     */
    private function isLocked(FuelVolumeEntry $fuelVolumeEntry): bool
    {
        $lockAfterDays = (int) config('fuel-volume.lock_after_days');
        $today = app(BusinessDayResolver::class)->today()->date;

        return $fuelVolumeEntry->business_date->diffInDays($today) > $lockAfterDays;
    }
}
