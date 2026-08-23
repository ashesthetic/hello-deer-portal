<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Core\Http\Controllers\AuditHistoryController;
use Modules\Core\Http\Controllers\AuditLogController;

/**
 * Loaded by CoreServiceProvider::registerAuditRoutes() under web+auth,
 * prefixed 'audit-log', named 'audit-log.' — a second, dedicated route
 * file alongside routes/auth.php, since Core's own registerRoutes() is
 * deliberately a no-op (routes/web.php stays empty). The two endpoints
 * here carry different abilities (view-audit-log for the global browser,
 * view-audit-history for the per-record AJAX endpoint), so each gets its
 * own ->middleware('can:...') group rather than sharing one at the
 * provider level.
 */
Route::middleware('can:view-audit-log')->group(function (): void {
    Route::get('/', [AuditLogController::class, 'index'])->name('index');
});

Route::middleware('can:view-audit-history')->group(function (): void {
    Route::get('/history', [AuditHistoryController::class, 'show'])->name('history');
});
