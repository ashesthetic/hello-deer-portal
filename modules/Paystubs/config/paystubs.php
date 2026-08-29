<?php

declare(strict_types=1);

use Modules\Core\Enums\Role;

return [
    /*
    |--------------------------------------------------------------------------
    | Payroll start date
    |--------------------------------------------------------------------------
    |
    | Bounds how far back the Generate page looks for ungenerated pay
    | dates (docs/payroll/phase-1-plan.md, decision 4). A plain config
    | date string, parsed at the one call site that needs it
    | (Modules\Paystubs\Services\PaystubGenerationService) — not a
    | banned bare date literal per .claude/rules/datetime.md, since
    | it's never used for "today" comparisons, only as one fixed
    | boundary of a PayPeriod::payDatesBetween() range.
    |
    */
    'payroll_start_date' => '2026-01-01',

    /*
    |--------------------------------------------------------------------------
    | Abilities
    |--------------------------------------------------------------------------
    |
    | docs/payroll/phase-1-plan.md's abilities plan, decision 1 (view
    | access: Admin & Super Admin only, no Manager, no staff self-view).
    | Root config/abilities.php's placeholder 'view-payroll' entry is
    | retired in favour of these — see that plan's own note on the
    | established refinement pattern (Entry/Employee/Users/WorkHours
    | all did the same). 'manage-accounting' stays there — it's the
    | wider future Accounting module's own placeholder, not this one's.
    |
    */
    'abilities' => [
        'paystubs.view' => Role::Admin,
        'paystubs.generate' => Role::Admin,
        'paystubs.void' => Role::Admin,
    ],
];
