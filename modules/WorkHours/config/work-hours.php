<?php

declare(strict_types=1);

use Modules\Core\Enums\Role;

return [
    /*
    |--------------------------------------------------------------------------
    | Abilities
    |--------------------------------------------------------------------------
    |
    | Staff have no access at all, not even to their own hours — see
    | Phase 0's confirmed visibility decision. delete-work-hours is
    | Admin — a manager can create/correct a row but not remove one.
    | override-work-hours currently floors at the same role as
    | manage-work-hours (only a manager/admin ever reaches the push UI
    | at all, since staff have none of these abilities) — kept as its
    | own named ability anyway, per WorkHoursPushService's "never the
    | default" override rule, so the bar can move independently later
    | without touching every other manage-work-hours call site.
    |
    */
    'abilities' => [
        'view-work-hours' => Role::Manager,
        'manage-work-hours' => Role::Manager,
        'delete-work-hours' => Role::Admin,
        'override-work-hours' => Role::Manager,
    ],

    /*
    |--------------------------------------------------------------------------
    | Work Hours
    |--------------------------------------------------------------------------
    |
    | lock_after_days: manager may create/edit a row only within this
    | many days of its work_date; admin and above can always edit
    | regardless of age. Mirrors FuelVolumeEntryPolicy::isLocked() — see
    | Modules\WorkHours\Policies\WorkHourPolicy (Phase 2).
    |
    | max_daily_minutes: a hard validation ceiling on worked_minutes —
    | catches a mistyped 80 instead of 8.0. Matches
    | config('schedule.max_shift_minutes') so the two modules' sanity
    | checks stay consistent.
    |
    */
    'lock_after_days' => 14,

    'max_daily_minutes' => 960,
];
