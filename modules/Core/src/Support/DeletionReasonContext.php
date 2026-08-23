<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Closure;

/**
 * Carries the reason string for an in-flight Financial-tier deletion from
 * Modules\Core\Concerns\SoftDeletes::deleteWithReason() to
 * Modules\Core\Listeners\AuditEloquentEvents, which both enforces its
 * presence for Financial-tier models and writes it onto the resulting
 * audit row. Same nesting-safe shape as Modules\Core\Models\Audit::
 * disableFor() — a cascaded delete stays inside the same withReason()
 * call for its whole transaction, so cascaded children inherit the
 * parent's stated reason for free. See .claude/rules/soft-deletes.md.
 */
final class DeletionReasonContext
{
    private ?string $reason = null;

    public function withReason(string $reason, Closure $callback): mixed
    {
        $previous = $this->reason;
        $this->reason = $reason;

        try {
            return $callback();
        } finally {
            $this->reason = $previous;
        }
    }

    public function current(): ?string
    {
        return $this->reason;
    }
}
