<?php

declare(strict_types=1);

use Modules\Core\Enums\Role;

return [
    /*
    |--------------------------------------------------------------------------
    | Abilities
    |--------------------------------------------------------------------------
    |
    | Floor is Admin, not SuperAdmin — an admin can view/create/edit/
    | delete ordinary users, just never a super admin. That record-level
    | restriction (and the "can't assign super_admin" rule) lives in
    | Modules\Users\Policies\UserPolicy and Role::assignableBy(), not
    | here — see .claude/rules/authorization.md.
    |
    */
    'abilities' => [
        'view-users' => Role::Admin,
        'manage-users' => Role::Admin,
        'view-sensitive-employee-data' => Role::Admin,
    ],

    /*
    |--------------------------------------------------------------------------
    | Positions
    |--------------------------------------------------------------------------
    |
    | Config-driven for now — no "Positions" admin screen exists yet.
    | Graduates to a Tools lookup table (the same shape as Teams) the day
    | someone needs to add/rename one without a deploy; until then this
    | array is the single source of truth for the position <select>.
    |
    */
    'positions' => [
        'Cashier',
        'Shift Supervisor',
        'Assistant Manager',
        'Store Manager',
        'Fuel Attendant',
        'Maintenance',
    ],
];
