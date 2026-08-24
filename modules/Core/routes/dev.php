<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Core\Http\Controllers\ComponentGalleryController;

/**
 * Loaded by CoreServiceProvider::registerDevRoutes() under web only
 * (no auth), prefixed 'dev', named 'dev.' — and only when
 * app()->environment('local'): this route must not exist at all
 * outside local, never merely be hidden behind an ability. A second,
 * dedicated route file alongside routes/auth.php/audit.php/menu.php,
 * since Core's own registerRoutes() is deliberately a no-op.
 */
Route::get('/components', ComponentGalleryController::class)->name('components');
