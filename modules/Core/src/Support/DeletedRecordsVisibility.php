<?php

declare(strict_types=1);

namespace Modules\Core\Support;

/**
 * Per-request "show me trashed rows" flag — activated only by
 * Modules\Core\Http\Middleware\ResolveDeletedRecordsVisibility, after
 * confirming can('view-deleted-records'). Bound as a singleton (one
 * instance per Application lifetime, matching PHP's shared-nothing
 * request model — the same reasoning as CorrelationId/AuditActor), so it
 * never survives past the request that set it: never a session value,
 * never a cookie, never a user preference.
 *
 * The ONLY place this is consulted is
 * Modules\Core\Concerns\SoftDeletes::scopeWithDeletedIfRequested() — an
 * explicit, opt-in query scope a controller calls by name. Nothing ever
 * strips SoftDeletingScope globally because of this flag; a report,
 * aggregate, or export query that never calls that scope is mechanically
 * unaffected by it. See .claude/rules/soft-deletes.md.
 */
final class DeletedRecordsVisibility
{
    private bool $active = false;

    public function activate(): void
    {
        $this->active = true;
    }

    public function isActive(): bool
    {
        return $this->active;
    }
}
