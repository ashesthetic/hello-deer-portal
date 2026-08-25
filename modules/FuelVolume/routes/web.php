<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\FuelVolume\Http\Controllers\FuelVolumeEntryController;

/*
|--------------------------------------------------------------------------
| FuelVolume Web Routes
|--------------------------------------------------------------------------
|
| Registered by FuelVolumeServiceProvider with web + auth middleware
| and a "fuel-volume" URL/route-name prefix already applied — keep this
| file a plain list of Route:: calls, no middleware/prefix boilerplate.
|
*/

// 'entries/create' is listed before the '/{fuelVolumeEntry}' wildcard
// routes below it for the same reason 'sections/create' is in Entry's
// own routes/web.php: Laravel matches in registration order, so a
// wildcard segment registered first would swallow the literal "create"
// segment as an attempted route-model-binding id.
Route::prefix('entries')->name('entries.')->group(function (): void {
    Route::get('/', [FuelVolumeEntryController::class, 'index'])->name('index');
    Route::get('/create', [FuelVolumeEntryController::class, 'create'])->name('create');
    Route::post('/', [FuelVolumeEntryController::class, 'store'])->name('store');
    Route::get('/{fuelVolumeEntry}', [FuelVolumeEntryController::class, 'show'])->name('show');
    Route::get('/{fuelVolumeEntry}/edit', [FuelVolumeEntryController::class, 'edit'])->name('edit');
    Route::put('/{fuelVolumeEntry}', [FuelVolumeEntryController::class, 'update'])->name('update');
    Route::delete('/{fuelVolumeEntry}', [FuelVolumeEntryController::class, 'destroy'])->name('destroy');
    Route::post('/{fuelVolumeEntry}/restore', [FuelVolumeEntryController::class, 'restore'])->name('restore');
});
