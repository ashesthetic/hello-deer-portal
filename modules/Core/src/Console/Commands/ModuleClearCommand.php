<?php

declare(strict_types=1);

namespace Modules\Core\Console\Commands;

use Illuminate\Console\Command;
use Modules\Core\ModuleManager;
use Modules\Core\Support\MenuRegistry;

final class ModuleClearCommand extends Command
{
    protected $signature = 'module:clear';

    protected $description = 'Clear the cached module manifest';

    public function handle(ModuleManager $manager): int
    {
        $manager->clearCache();

        $this->components->info('Module manifest cache cleared.');

        // Invalidate the per-role menu tree cache too — see
        // .claude/rules/navigation.md. Run `module:cache` afterward to
        // rewarm it before deploying.
        MenuRegistry::invalidate();

        $this->components->info('Menu tree cache cleared.');

        return self::SUCCESS;
    }
}
