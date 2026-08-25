<?php

declare(strict_types=1);

use Modules\Core\Enums\Role;

return [
    /*
    |--------------------------------------------------------------------------
    | Abilities
    |--------------------------------------------------------------------------
    |
    | The first module where staff can write, not just read — see
    | FuelVolumeEntryPolicy for the record-level nuance (lock window,
    | reopen-a-complete-entry) a flat Role floor can't express on its own.
    |
    */
    'abilities' => [
        'view-fuel-volume' => Role::Staff,
        'manage-fuel-volume' => Role::Staff,
        'delete-fuel-volume' => Role::Admin,
    ],

    /*
    |--------------------------------------------------------------------------
    | Fuel Volume
    |--------------------------------------------------------------------------
    |
    | lock_after_days: staff may create/edit an entry only within this
    | many days of its business_date; admin and above can always edit
    | regardless of age. See FuelVolumeEntryPolicy::isLocked().
    |
    */
    'lock_after_days' => 2,
];
