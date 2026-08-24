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
        'view-daily-entry' => Role::Admin,
        'create-daily-entry' => Role::Admin,
        'void-daily-entry' => Role::Admin,
        // Phase 3 (Sections CRUD) is the real screen this gates; the
        // departments options endpoint below (Phase 2) is gated on the
        // same ability ahead of that screen existing, per the phase 2
        // brief's "same ability as the Sections screen" requirement.
        'manage-sections' => Role::Admin,
    ],
];
