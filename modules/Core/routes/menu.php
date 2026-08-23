<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Core\Http\Controllers\MenuController;

/*
|--------------------------------------------------------------------------
| Menu (children sub-page) Routes
|--------------------------------------------------------------------------
|
| Registered by CoreServiceProvider::registerMenuRoutes() with web + auth
| middleware and a "menu" URL/route-name prefix already applied. Not a
| module route file (Core's own registerRoutes() is a deliberate no-op —
| see registerAuthRoutes()/registerAuditRoutes() for the same pattern).
|
*/

Route::get('/{key}', [MenuController::class, 'show'])->name('show');
