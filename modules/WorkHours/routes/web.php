<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\WorkHours\Http\Controllers\WorkHourController;
use Modules\WorkHours\Http\Controllers\WorkHoursPushController;

/*
|--------------------------------------------------------------------------
| WorkHours Web Routes
|--------------------------------------------------------------------------
|
| Registered by WorkHoursServiceProvider with web + auth middleware
| and a "work-hours" URL/route-name prefix already applied — keep this
| file a plain list of Route:: calls, no middleware/prefix boilerplate.
|
*/

// 'create' listed before the '/{workHour}' wildcard routes below it —
// same reason 'entries/create' precedes '/{fuelVolumeEntry}' in
// FuelVolume's own routes/web.php: Laravel matches in registration
// order, so a wildcard segment registered first would swallow "create"
// as an attempted route-model-binding id.
Route::get('/', [WorkHourController::class, 'index'])->name('index');
Route::get('/create', [WorkHourController::class, 'create'])->name('create');
Route::post('/', [WorkHourController::class, 'store'])->name('store');
Route::get('/{workHour}', [WorkHourController::class, 'show'])->name('show');
Route::get('/{workHour}/edit', [WorkHourController::class, 'edit'])->name('edit');
Route::put('/{workHour}', [WorkHourController::class, 'update'])->name('update');

// The delete-confirmation modal itself is client-side (Alpine + x-modal,
// built in Phase 4 alongside the rest of the CRUD screens — see
// FuelVolume's entries/partials/row-actions.blade.php for the pattern
// this will copy) — this is the plain destroy route its form posts to,
// same as every other soft-deletable module's own destroy route.
Route::delete('/{workHour}', [WorkHourController::class, 'destroy'])->name('destroy');
Route::post('/{workHour}/restore', [WorkHourController::class, 'restore'])->name('restore');

// Pushed from the Employee schedule show page — a component this
// module owns and renders there (Phase 3, see .claude/rules/cross-
// module.md). preview() never writes; apply() executes exactly the
// plan preview() just returned.
Route::post('/push/preview', [WorkHoursPushController::class, 'preview'])->name('push.preview');
Route::post('/push/apply', [WorkHoursPushController::class, 'apply'])->name('push.apply');
