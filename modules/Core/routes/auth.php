<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Core\Http\Controllers\Auth\LoginController;
use Modules\Core\Http\Controllers\DashboardController;

/*
|--------------------------------------------------------------------------
| Core Auth Routes
|--------------------------------------------------------------------------
|
| Registered directly by CoreServiceProvider with plain "web" middleware
| — no auth requirement (this IS the login flow), no "core" URL prefix.
| Every other module's routes go through the standard
| ModuleServiceProvider::registerRoutes() wrapping instead; this file is
| Core's one deliberate exception.
|
*/

Route::get('/login', [LoginController::class, 'create'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'store'])->name('login.store')->middleware('guest');
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout')->middleware('auth');

Route::get('/dashboard', DashboardController::class)->name('dashboard')->middleware('auth');
