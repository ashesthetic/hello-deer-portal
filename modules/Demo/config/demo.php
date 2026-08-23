<?php

declare(strict_types=1);

use Modules\Core\Enums\Role;

/*
|--------------------------------------------------------------------------
| Abilities
|--------------------------------------------------------------------------
|
| Demo-scoped abilities, merged into the app-wide ability map by
| CoreServiceProvider — see config/abilities.php and
| .claude/rules/authorization.md for the module-contribution pattern.
|
*/
return [
    'abilities' => [
        'demo.view-items' => Role::Staff,
        'demo.delete-item' => Role::Manager,
        'demo.view-expenses' => Role::Staff,
        'demo.delete-expense' => Role::Manager,
    ],
];
