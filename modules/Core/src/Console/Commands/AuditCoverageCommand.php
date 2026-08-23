<?php

declare(strict_types=1);

namespace Modules\Core\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Modules\Core\Support\AuditAttributeResolver;
use Modules\Core\Support\ModelDiscovery;

/**
 * `php artisan audit:coverage` lists every Eloquent model in the app with
 * its audit tier, or UNCLASSIFIED. `--check` exits non-zero if any model
 * is UNCLASSIFIED — wired into `composer check`, so the build fails the
 * moment a new model exists without an explicit #[Audited]/#[NotAudited]
 * choice. This is what makes coverage automatic rather than a matter of
 * remembering: every model is audited (Operational by default) from the
 * moment it exists; the build just won't let that default go unreviewed.
 * See .claude/rules/auditing.md.
 */
final class AuditCoverageCommand extends Command
{
    protected $signature = 'audit:coverage {--check : Exit non-zero if any model is unclassified}';

    protected $description = 'List every model\'s audit tier, or fail the build on an unclassified one';

    public function handle(): int
    {
        $rows = [];
        $unclassifiedCount = 0;

        foreach ($this->modelClasses() as $class) {
            $classification = AuditAttributeResolver::classify($class);

            $status = match (true) {
                ! $classification->isExplicit => '<fg=red>UNCLASSIFIED</>',
                ! $classification->isAudited() => '<fg=yellow>NOT AUDITED</> ('.$classification->notAuditedReason.')',
                default => '<fg=green>classified</>',
            };

            if (! $classification->isExplicit) {
                $unclassifiedCount++;
            }

            $rows[] = [$class, $classification->tier?->label() ?? '—', $status];
        }

        usort($rows, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

        $this->table(['Model', 'Tier', 'Status'], $rows);

        if ($this->option('check') && $unclassifiedCount > 0) {
            $this->components->error(
                "{$unclassifiedCount} model(s) have no #[Audited]/#[NotAudited] attribute. ".
                'Declare a tier — see .claude/rules/auditing.md.'
            );

            return self::FAILURE;
        }

        $this->components->info(
            $this->option('check') ? 'audit:coverage: every model is classified.' : 'audit:coverage: OK.'
        );

        return self::SUCCESS;
    }

    /**
     * @return array<int, class-string<Model>>
     */
    private function modelClasses(): array
    {
        return ModelDiscovery::classes();
    }
}
