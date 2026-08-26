<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Employee\Http\Controllers\ScheduleController;

/*
|--------------------------------------------------------------------------
| Employee Web Routes
|--------------------------------------------------------------------------
|
| Registered by EmployeeServiceProvider with web + auth middleware
| and a "employee" URL/route-name prefix already applied — keep this
| file a plain list of Route:: calls, no middleware/prefix boilerplate.
| Every action authorizes itself against SchedulePolicy — no group-level
| ->middleware('can:...') here, since the floor differs per action
| (view-schedule for reads, manage-schedule for writes, delete-schedule
| to remove).
|
*/

Route::get('schedules', [ScheduleController::class, 'index'])->name('schedules.index');
Route::get('schedules/create', [ScheduleController::class, 'create'])->name('schedules.create');
Route::post('schedules', [ScheduleController::class, 'store'])->name('schedules.store');
Route::get('schedules/{schedule}', [ScheduleController::class, 'show'])->name('schedules.show');
Route::get('schedules/{schedule}/edit', [ScheduleController::class, 'edit'])->name('schedules.edit');
Route::put('schedules/{schedule}', [ScheduleController::class, 'update'])->name('schedules.update');
Route::delete('schedules/{schedule}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');
Route::post('schedules/{schedule}/restore', [ScheduleController::class, 'restore'])->name('schedules.restore');
Route::post('schedules/{schedule}/publish', [ScheduleController::class, 'publish'])->name('schedules.publish');
Route::post('schedules/{schedule}/unpublish', [ScheduleController::class, 'unpublish'])->name('schedules.unpublish');
Route::post('schedules/{schedule}/copy-from', [ScheduleController::class, 'copyFrom'])->name('schedules.copy-from');
