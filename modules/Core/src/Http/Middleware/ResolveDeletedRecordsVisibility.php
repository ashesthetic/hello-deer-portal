<?php

declare(strict_types=1);

namespace Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Audit;
use Modules\Core\Support\DeletedRecordsVisibility;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reads the per-request ?with_deleted=1 flag. If the current user can
 * can('view-deleted-records') (super_admin only), activates
 * Modules\Core\Support\DeletedRecordsVisibility for the rest of this
 * request and logs one activation audit row — viewing deleted data is a
 * sensitive read. For anyone else, the parameter is stripped from the
 * request entirely rather than causing a 403, so a shared or bookmarked
 * URL just silently degrades to normal behaviour.
 *
 * Registered per-module by Modules\Core\Support\ModuleServiceProvider::webMiddleware(),
 * right after 'auth' — NOT globally in bootstrap/app.php (an earlier
 * revision did that, and request()->user() is always null that early in
 * the pipeline, since session/auth resolve inside the route-group
 * middleware, not the global stack — the flag silently never activated
 * for anyone, ever). Needs a correlation_id already stamped for its
 * activation audit row, which StampCorrelationId (still global, no
 * user() dependency) guarantees regardless of ordering here. See
 * .claude/rules/soft-deletes.md.
 */
final class ResolveDeletedRecordsVisibility
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->query('with_deleted') === null) {
            return $next($request);
        }

        if ($request->user()?->can('view-deleted-records')) {
            app(DeletedRecordsVisibility::class)->activate();

            Audit::write([
                'subject_type' => self::class,
                'subject_id' => 0,
                'subject_label' => 'Deleted records visibility',
                'tier' => AuditTier::Operational,
                'event' => 'deleted_records_visibility_activated',
                'store_id' => null,
            ]);
        } else {
            $request->query->remove('with_deleted');
        }

        return $next($request);
    }
}
