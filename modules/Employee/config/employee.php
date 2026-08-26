<?php

declare(strict_types=1);

use Modules\Core\Enums\Role;

return [

    /*
    |--------------------------------------------------------------------------
    | Abilities
    |--------------------------------------------------------------------------
    |
    | Replaces the placeholder view-own-schedule/manage-schedules/
    | manage-employees entries that used to be seeded in root
    | config/abilities.php — see that file's own docblock for the
    | refinement pattern Entry/Users already established.
    |
    */
    'abilities' => [
        // Staff+ see the *published* schedule for the whole store. A
        // draft week is invisible below manager — SchedulePolicy denies
        // it outright (genuinely absent from the index query too, not
        // just a 403 on a link that would otherwise render).
        'view-schedule' => Role::Staff,
        // Create/edit/copy/publish/unpublish. SchedulePolicy adds one
        // extra floor on top: a week whose end date has passed is
        // editable by admin+ only, manager locked out once it's over.
        'manage-schedule' => Role::Manager,
        'delete-schedule' => Role::Admin,
    ],

];
