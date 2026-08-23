<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Users\Http\Controllers\TeamController;
use Modules\Users\Http\Controllers\UserController;
use Modules\Users\Http\Controllers\UserDocumentController;
use Modules\Users\Http\Controllers\UserRestoreController;

/*
|--------------------------------------------------------------------------
| Users Web Routes
|--------------------------------------------------------------------------
|
| Registered by UsersServiceProvider with web + auth middleware and a
| "users" URL/route-name prefix already applied. No module-wide
| $minimumRole here (see UsersServiceProvider) — this file hosts two
| different floors, so each route carries its own `can:` middleware:
| view-users/manage-users (Admin+) for the User* routes, manage-teams
| (Manager+) for the Team routes. Both are still record-level-checked
| again in the controller via $this->authorize() against the real
| policy/ability — the route middleware is the "get out early" floor,
| not the only check.
|
| The /teams/* group is listed BEFORE any /{user} wildcard route below —
| Laravel matches in registration order, so /users/teams would otherwise
| be swallowed by /{user} (attempting to route-model-bind a User with ID
| "teams", 404ing) before ever reaching the literal /teams segment.
|
*/

Route::prefix('teams')->name('teams.')->middleware('can:manage-teams')->group(function (): void {
    Route::get('/', [TeamController::class, 'index'])->name('index');
    Route::get('/create', [TeamController::class, 'create'])->name('create');
    Route::post('/', [TeamController::class, 'store'])->name('store');
    Route::get('/{team}/edit', [TeamController::class, 'edit'])->name('edit');
    Route::put('/{team}', [TeamController::class, 'update'])->name('update');
    Route::delete('/{team}', [TeamController::class, 'destroy'])->name('destroy');
});

Route::get('/', [UserController::class, 'index'])->name('index')->middleware('can:view-users');
Route::get('/create', [UserController::class, 'create'])->name('create')->middleware('can:manage-users');
Route::post('/', [UserController::class, 'store'])->name('store')->middleware('can:manage-users');
Route::get('/{user}', [UserController::class, 'show'])->name('show')->middleware('can:view-users');
Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit')->middleware('can:manage-users');
Route::put('/{user}', [UserController::class, 'update'])->name('update')->middleware('can:manage-users');
Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy')->middleware('can:manage-users');
Route::post('/{user}/restore', UserRestoreController::class)->name('restore')->middleware('can:view-deleted-records');

Route::get('/{user}/photo', [UserDocumentController::class, 'photo'])->name('photo');
Route::get('/{user}/id-file', [UserDocumentController::class, 'idFile'])->name('id-file')->middleware('can:view-sensitive-employee-data');
Route::get('/{user}/work-permit-file', [UserDocumentController::class, 'workPermitFile'])->name('work-permit-file')->middleware('can:view-sensitive-employee-data');
Route::get('/{user}/reveal-sin', [UserDocumentController::class, 'revealSin'])->name('reveal-sin')->middleware('can:view-sensitive-employee-data');
