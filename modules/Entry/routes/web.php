<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Entry\Http\Controllers\DailyEntryController;
use Modules\Entry\Http\Controllers\DepartmentOptionsController;
use Modules\Entry\Http\Controllers\SectionController;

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

// 'daily-data/create' is listed before the '/{dailyEntry}' wildcard
// routes below it for the same reason 'sections/create' is, just below.
Route::prefix('daily-data')->name('daily-data.')->group(function (): void {
    Route::get('/', [DailyEntryController::class, 'index'])->name('index');
    Route::get('/create', [DailyEntryController::class, 'create'])->name('create');
    Route::post('/', [DailyEntryController::class, 'store'])->name('store');
    Route::get('/{dailyEntry}', [DailyEntryController::class, 'show'])->name('show');
    Route::get('/{dailyEntry}/edit', [DailyEntryController::class, 'edit'])->name('edit');
    Route::put('/{dailyEntry}', [DailyEntryController::class, 'update'])->name('update');
    Route::delete('/{dailyEntry}', [DailyEntryController::class, 'destroy'])->name('destroy');
    Route::post('/{dailyEntry}/restore', [DailyEntryController::class, 'restore'])->name('restore');
});

Route::get('departments/options', DepartmentOptionsController::class)->name('departments.options');

// 'sections/create' is listed before the '/{section}' wildcard routes
// below it for the same reason Users' routes/web.php documents for its
// own /teams group: Laravel matches in registration order, so a wildcard
// segment registered first would swallow the literal "create" segment
// as an attempted route-model-binding id.
Route::prefix('sections')->name('sections.')->group(function (): void {
    Route::get('/', [SectionController::class, 'index'])->name('index');
    Route::get('/create', [SectionController::class, 'create'])->name('create');
    Route::post('/', [SectionController::class, 'store'])->name('store');
    Route::get('/{section}/edit', [SectionController::class, 'edit'])->name('edit');
    Route::put('/{section}', [SectionController::class, 'update'])->name('update');
    Route::delete('/{section}', [SectionController::class, 'destroy'])->name('destroy');
    Route::post('/{section}/restore', [SectionController::class, 'restore'])->name('restore');
});
