<?php

declare(strict_types=1);

namespace Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Core\Support\AuditSource;
use Modules\Core\Support\CorrelationId;
use Symfony\Component\HttpFoundation\Response;

/**
 * One UUID per web/api request, stamped before any module's route
 * middleware runs — so a single form submission touching fourteen rows
 * writes fourteen audit rows sharing one correlation_id, grouped as one
 * timeline event in <x-audit-history>. Registered globally in
 * bootstrap/app.php (not per-module: correlation stamping has to run
 * before every module's own web+auth group, including Core's own
 * unauthenticated login/logout routes — no per-module hook reaches that
 * early). See .claude/rules/auditing.md.
 */
final class StampCorrelationId
{
    public function handle(Request $request, Closure $next): Response
    {
        app(CorrelationId::class)->set((string) Str::uuid());
        app(AuditSource::class)->set($request->is('api/*') ? 'api' : 'web');

        return $next($request);
    }
}
