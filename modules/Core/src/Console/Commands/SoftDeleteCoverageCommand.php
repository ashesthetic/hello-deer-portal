<?php

declare(strict_types=1);

namespace Modules\Core\Console\Commands;

use Illuminate\Console\Command;
use Modules\Core\Support\ModelDiscovery;
use Modules\Core\Support\SoftDeleteAttributeResolver;

/**
 * `php artisan softdelete:coverage` lists every Eloquent model in the app
 * with its soft-delete status, or MISSING. `--check` exits non-zero if any
 * model is MISSING — wired into `composer check`, so the build fails the
 * moment a new model exists without either Modules\Core\Concerns\SoftDeletes
 * or a reasoned #[NotSoftDeleted] opt-out. Same shape as
 * Modules\Core\Console\Commands\AuditCoverageCommand — see
 * .claude/rules/soft-deletes.md.
 */
final class SoftDeleteCoverageCommand extends Command
{
    protected $signature = 'softdelete:coverage {--check : Exit non-zero if any model is missing SoftDeletes}';

    protected $description = "List every model's soft-delete status, or fail the build on a missing one";

    public function handle(): int
    {
        $rows = [];
        $missingCount = 0;

        foreach (ModelDiscovery::classes() as $class) {
            $classification = SoftDeleteAttributeResolver::classify($class);

            $status = match (true) {
                $classification->usesSoftDeletes => '<fg=green>SOFT-DELETED</>',
                $classification->notSoftDeletedReason !== null => '<fg=yellow>OPTED OUT</> ('.$classification->notSoftDeletedReason.')',
                default => '<fg=red>MISSING</>',
            };

            if (! $classification->isCompliant()) {
                $missingCount++;
            }

            $rows[] = [$class, $status];
        }

        usort($rows, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

        $this->table(['Model', 'Status'], $rows);

        if ($this->option('check') && $missingCount > 0) {
            $this->components->error(
                "{$missingCount} model(s) are missing SoftDeletes. ".
                'Use Modules\Core\Concerns\SoftDeletes, or a reasoned #[NotSoftDeleted] — see .claude/rules/soft-deletes.md.'
            );

            return self::FAILURE;
        }

        $this->components->info(
            $this->option('check') ? 'softdelete:coverage: every model soft-deletes or is a reasoned exception.' : 'softdelete:coverage: OK.'
        );

        return self::SUCCESS;
    }
}
