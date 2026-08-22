<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use Modules\Core\Providers\CoreServiceProvider;

/*
|--------------------------------------------------------------------------
| Provider Registration
|--------------------------------------------------------------------------
|
| This file registers exactly two providers, both static, both set once:
| Laravel's own AppServiceProvider, and Core's provider — the only module
| provider ever registered here directly. CoreServiceProvider boots the
| ModuleManager, which discovers and registers every other module from
| its module.json on its own. Adding a business module (Entry,
| Employees, ...) never means adding a line to this file.
|
*/

return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
];
