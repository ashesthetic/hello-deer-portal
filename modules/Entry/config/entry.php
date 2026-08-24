<?php

declare(strict_types=1);

use Modules\Core\Enums\Role;

return [
    /*
    |--------------------------------------------------------------------------
    | Abilities
    |--------------------------------------------------------------------------
    |
    | Moved out of the root config/abilities.php now that Entry is a real
    | module — see that file's own docblock for the refinement pattern.
    |
    */
    'abilities' => [
        // Admin and above only, end to end — no manager/staff access at
        // all, confirmed during Daily Data's own Phase 0 (overriding
        // that feature's original manager/admin split). Renamed from
        // the placeholder view-daily-entry/create-daily-entry/
        // void-daily-entry reserved ahead of this build — nothing
        // consumed those slugs yet, so renaming cost nothing. Same
        // Role::Admin floor as before, just named for what the feature
        // actually turned out to be.
        'view-daily-data' => Role::Admin,
        'manage-daily-data' => Role::Admin,
        'delete-daily-data' => Role::Admin,
        // One tier above every other Daily Data ability — gates the
        // Voids & Key Overrides section only (void_transaction_count,
        // undo_key_hits, clear_key_hits), not the record as a whole.
        // Even an admin (who can otherwise view/manage/delete the same
        // entry) neither sees nor can submit these three fields. See
        // docs/modules/daily-data.md.
        'view-daily-data-sensitive' => Role::SuperAdmin,
        'manage-daily-data-sensitive' => Role::SuperAdmin,
        // Phase 3 (Sections CRUD) is the real screen this gates; the
        // departments options endpoint below (Phase 2) is gated on the
        // same ability ahead of that screen existing, per the phase 2
        // brief's "same ability as the Sections screen" requirement.
        'manage-sections' => Role::Admin,
    ],

    /*
    |--------------------------------------------------------------------------
    | Daily Data
    |--------------------------------------------------------------------------
    |
    | tolerance_cents: the reconciler (Modules\Entry\Services\
    | DailyEntryReconciler) treats a check whose variance is within this
    | many cents as informational rather than a warning. Default 0 — any
    | disagreement at all is a warning until a store asks for slack.
    | Reconciliation never blocks a save either way.
    |
    */
    'daily_data' => [
        'tolerance_cents' => 0,
    ],
];
