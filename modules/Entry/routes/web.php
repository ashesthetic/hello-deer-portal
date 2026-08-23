<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Entry\Http\Controllers\DailyDataController;

/*
|--------------------------------------------------------------------------
| Entry Web Routes
|--------------------------------------------------------------------------
|
| Registered by EntryServiceProvider with web + auth middleware
| and a "entry" URL/route-name prefix already applied — keep this
| file a plain list of Route:: calls, no middleware/prefix boilerplate.
|
*/

Route::get('daily-data', [DailyDataController::class, 'index'])->name('daily-data');
