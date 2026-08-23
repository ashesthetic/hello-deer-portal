<?php

declare(strict_types=1);

namespace Modules\Core\Console\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Audit;

/**
 * Reference-tier audit rows (lookup/config-table changes — event and
 * actor only, no field diffs) are purged after their retention window
 * (AuditTier::Reference->retentionMonths(), currently 12) — everything
 * else (Financial, Operational) is never purged. See
 * .claude/rules/auditing.md.
 */
final class PurgeReferenceAuditsCommand extends Command
{
    protected $signature = 'audit:purge-reference {--dry-run : Report what would be deleted without deleting it}';

    protected $description = 'Delete Reference-tier audit rows past their retention window';

    public function handle(): int
    {
        $months = AuditTier::Reference->retentionMonths();

        if ($months === null) {
            $this->components->error('AuditTier::Reference has no retention window configured.');

            return self::FAILURE;
        }

        // A plain UTC ::now(), not AppDate::now() — this is a rolling
        // elapsed-time cutoff, not a calendar/business-day boundary, so
        // there's no Alberta-local conversion to do. AppDate::now()
        // deliberately carries the Alberta display timezone, which would
        // be wrong to bind straight into a query against a UTC column —
        // see .claude/rules/datetime.md ("never as a query-bound value").
        $cutoff = CarbonImmutable::now()->subMonths($months);

        $query = Audit::query()
            ->where('tier', AuditTier::Reference->value)
            ->where('created_at', '<', $cutoff);

        $count = $query->count();

        if ($this->option('dry-run')) {
            $this->components->info("Would delete {$count} Reference-tier audit row(s) older than {$months} month(s).");

            return self::SUCCESS;
        }

        // Bulk ->delete() — the one sanctioned exception to the ban in
        // scripts/check-conventions.sh: Audit's own append-only guard
        // only fires on instance-level Eloquent events, and retention
        // purging is exactly the documented, deliberate exception to
        // "never delete an audit row" (see Modules\Core\Models\Audit's
        // own docblock).
        $query->delete(); // check-conventions-ignore: sanctioned Reference-tier retention purge, see .claude/rules/auditing.md

        $this->components->info("Deleted {$count} Reference-tier audit row(s) older than {$months} month(s).");

        return self::SUCCESS;
    }
}
