<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Paystubs\Http\Controllers\GenerateController;
use Modules\Paystubs\Http\Controllers\PaystubController;

/*
|--------------------------------------------------------------------------
| Paystubs Web Routes
|--------------------------------------------------------------------------
|
| Registered by PaystubsServiceProvider with web + auth middleware
| and a "paystubs" URL/route-name prefix already applied — keep this
| file a plain list of Route:: calls, no middleware/prefix boilerplate.
|
*/

// The three-page generate flow — see GenerateController's own docblock.
// 'generate' listed before any future '/{paystub}' wildcard route
// (Phase 7), same reason WorkHours/FuelVolume's own routes list
// 'create' before their wildcard routes.
Route::get('/generate', [GenerateController::class, 'index'])->name('generate.index');
Route::get('/generate/{payDate}/preview', [GenerateController::class, 'preview'])
    ->name('generate.preview')
    ->where('payDate', '\d{4}-\d{2}-\d{2}');
Route::post('/generate/{payDate}/confirm', [GenerateController::class, 'confirm'])
    ->name('generate.confirm')
    ->where('payDate', '\d{4}-\d{2}-\d{2}');
Route::get('/generate/{payDate}/result', [GenerateController::class, 'result'])
    ->name('generate.result')
    ->where('payDate', '\d{4}-\d{2}-\d{2}');

// All Paystubs — list, the printable document, void. 'generate' above
// is registered first so its own literal '/generate*' segments are
// never swallowed by the '/{paystub}' wildcard below (same ordering
// reasoning WorkHours/FuelVolume's own routes/web.php document).
Route::get('/', [PaystubController::class, 'index'])->name('index');
Route::get('/{paystub}', [PaystubController::class, 'show'])->name('show')->where('paystub', '\d+');
Route::post('/{paystub}/void', [PaystubController::class, 'void'])->name('void')->where('paystub', '\d+');
