<?php

declare(strict_types=1);

use Modules\Core\Enums\Role;

/*
|--------------------------------------------------------------------------
| Ability Map
|--------------------------------------------------------------------------
|
| The single source of truth for "what role can do what". Every check
| app-wide (can('ability'), @can, ->middleware('can:ability'),
| Gate::allows()) resolves against this map plus whatever an enabled
| module contributes via its own config/{module}.php 'abilities' key —
| see .claude/rules/authorization.md. Registered as real Gates by
| Modules\Core\Providers\CoreServiceProvider.
|
| A value is either a Role (the minimum role required, via
| Role::atLeast()) or an array-callable ([SomeClass::class, 'method'])
| for a check more complex than a role floor — deliberately NOT a raw
| Closure: config:cache calls var_export() on the whole merged config
| array, and closures aren't cache-safe. Backed-enum cases (Role::Staff
| etc.) ARE var_export-safe (PHP 8.1+), so Role values here are fine.
|
| Keep entries coarse — this file seeds only what's inferable from the
| module list in CLAUDE.md (Entry, Employees, Accounting, Reports,
| Tools, Users, none of which exist yet) and gets refined as each module
| is actually built.
|
*/

return [
    'view-dashboard' => Role::Staff,

    // Entry — daily till/shift entry
    'view-daily-entry' => Role::Staff,
    'create-daily-entry' => Role::Staff,
    'void-daily-entry' => Role::Manager,

    // Employees — schedules, staffing
    'view-own-schedule' => Role::Staff,
    'manage-schedules' => Role::Manager,
    'manage-employees' => Role::Manager,

    // Accounting — payroll + books
    'view-payroll' => Role::Admin,
    'manage-accounting' => Role::Admin,

    // Reports
    'view-reports' => Role::Manager,
    'view-financial-reports' => Role::Admin,

    // Tools
    'use-tools' => Role::Manager,

    // Auditing — see .claude/rules/auditing.md
    'view-audit-history' => Role::Manager,
    'view-audit-log' => Role::Admin,

    // Soft deletes — see .claude/rules/soft-deletes.md
    'view-deleted-records' => Role::SuperAdmin,

    // Users — user/role management
    'manage-users' => Role::SuperAdmin,
];
