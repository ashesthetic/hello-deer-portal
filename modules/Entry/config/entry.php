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
        'view-daily-entry' => Role::Staff,
        'create-daily-entry' => Role::Staff,
        'void-daily-entry' => Role::Manager,
    ],
];
