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
| module list in CLAUDE.md (Employees, Accounting, Reports, Tools, none
| of which exist yet) and gets refined as each module is actually built —
| Entry and Users have already had their own abilities move out to
| modules/Entry/config/entry.php and modules/Users/config/users.php
| respectively, the same refinement this docblock describes.
|
*/

return [
    'view-dashboard' => Role::Staff,

    // Entry's own abilities now live in modules/Entry/config/entry.php.
    // Employee's own (view-schedule/manage-schedule/delete-schedule) now
    // live in modules/Employee/config/employee.php, replacing the
    // view-own-schedule/manage-schedules/manage-employees placeholders
    // that used to be seeded here — same refinement this docblock
    // describes, now that Employee is a real module.

    // Payroll's own abilities now live in modules/Paystubs/config/paystubs.php
    // (paystubs.view/paystubs.generate/paystubs.void), replacing the
    // view-payroll placeholder that used to be seeded here — same
    // refinement this docblock describes, now that Paystubs is a real
    // module. manage-accounting stays — it's the wider future
    // Accounting module's own placeholder (books, not just payroll),
    // which still doesn't exist (root CLAUDE.md).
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

    // Teams — Core-hosted (see CLAUDE.md's "Out of scope right now"),
    // menu-nested under "Tools" without a Tools module existing.
    'manage-teams' => Role::Manager,

    // Users' own abilities (view-users, manage-users,
    // view-sensitive-employee-data) now live in modules/Users/config/users.php
    // — the module-contribution pattern this file's docblock describes,
    // now that Users is an actual module rather than a seeded stub.
];
