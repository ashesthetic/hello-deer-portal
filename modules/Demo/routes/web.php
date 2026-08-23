<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Demo\Http\Controllers\DemoExpenseController;
use Modules\Demo\Http\Controllers\DemoItemController;

/*
|--------------------------------------------------------------------------
| Demo Web Routes
|--------------------------------------------------------------------------
|
| Registered by DemoServiceProvider with web + auth middleware and a
| "demo" URL/route-name prefix already applied — this file is just a
| plain resource route, the pattern every future module follows.
|
*/

Route::resource('items', DemoItemController::class)
    ->except(['show'])
    ->parameters(['items' => 'demoItem']);

/*
|--------------------------------------------------------------------------
| Demo Expenses — the soft-delete system's "prove it" model
|--------------------------------------------------------------------------
|
| Deliberately minimal (index/delete/restore only, no create/edit UI) —
| its only job is demonstrating deleteWithReason(), cascades, and the
| ?with_deleted= visibility flag end to end. See
| .claude/rules/soft-deletes.md.
|
*/
Route::get('expenses', [DemoExpenseController::class, 'index'])->name('expenses.index');
Route::delete('expenses/{demoExpense}', [DemoExpenseController::class, 'destroy'])->name('expenses.destroy');
Route::post('expenses/{demoExpense}/restore', [DemoExpenseController::class, 'restore'])->name('expenses.restore');
